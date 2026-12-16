<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryRequest;
use App\Models\RequestStatusLog;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryRequestService
{
    public function __construct(private NotificationService $notifications) {}

    public function create(User $user, array $lines, ?string $notes = null, ?int $resubmitOf = null): InventoryRequest
    {
        [$request, $log] = DB::transaction(function () use ($user, $lines, $notes, $resubmitOf) {
            if ($resubmitOf) {
                $this->ensureResubmittable($user, $resubmitOf);
            }

            $request = InventoryRequest::create([
                'request_code' => InventoryRequest::nextCode(),
                'requested_by' => $user->id,
                'status' => InventoryRequest::PENDING,
                'total_items_count' => count($lines),
                'total_qty' => collect($lines)->sum('quantity'),
                'notes' => $notes,
                'resubmitted_from_id' => $resubmitOf,
            ]);

            foreach ($lines as $line) {
                $request->items()->create([
                    'inventory_item_id' => $line['inventory_item_id'],
                    'quantity_requested' => $line['quantity'],
                ]);
            }

            $log = $this->log($request, null, InventoryRequest::PENDING, $user, $resubmitOf ? 'Resubmitted after rejection' : null);

            return [$request, $log];
        });

        $this->notifications->requestSubmitted($request, $log);

        return $request;
    }

    /**
     * @param  array<int, float>  $quantities  approved quantity per request line id; lines left out are approved as requested
     */
    public function approve(InventoryRequest $request, User $reviewer, ?string $remarks = null, array $quantities = []): void
    {
        [$locked, $log] = DB::transaction(function () use ($request, $reviewer, $remarks, $quantities) {
            $locked = InventoryRequest::whereKey($request->id)->lockForUpdate()->first();
            $this->ensureCanApprove($locked);

            $from = $locked->status;

            $lines = $locked->items()->get();
            $approved = $lines->mapWithKeys(fn ($l) => [$l->id => (float) ($quantities[$l->id] ?? $l->quantity_requested)]);

            if ($approved->sum() <= 0) {
                throw ValidationException::withMessages(['items' => 'Approve at least one item, or reject the request instead.']);
            }

            $changes = [];

            foreach ($lines as $line) {
                $quantity = $approved[$line->id];
                $line->update(['quantity_approved' => $quantity]);
                $item = InventoryItem::whereKey($line->inventory_item_id)->lockForUpdate()->first();

                if ($line->wasAdjusted()) {
                    $changes[] = "{$item->name} {$line->quantity_requested} to {$quantity} {$item->unit}";
                }

                if ($quantity <= 0) {
                    continue;
                }

                if ($item->archived_at) {
                    throw ValidationException::withMessages(['items' => "{$item->name} is archived. Restore it first, or set its quantity to 0."]);
                }

            }

            $locked->update([
                'status' => InventoryRequest::APPROVED,
                'rejection_reason' => null,
                'controller_remarks' => $remarks,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            $note = trim(($changes ? 'Quantities adjusted: '.implode(', ', $changes).'. ' : '').$remarks);

            return [$locked, $this->log($locked, $from, InventoryRequest::APPROVED, $reviewer, $note ?: null)];
        });

        $this->notifications->requestDecided($locked->fresh(), $log);
    }

    /** The delivery arrived: this is the only step of a request that adds stock. */
    public function receive(InventoryRequest $request, User $receiver): void
    {
        $locked = DB::transaction(function () use ($request, $receiver) {
            $locked = InventoryRequest::whereKey($request->id)->lockForUpdate()->first();

            if ($locked->status !== InventoryRequest::APPROVED) {
                throw ValidationException::withMessages([
                    'request' => $locked->status === InventoryRequest::RECEIVED
                        ? "{$locked->request_code} has already been received."
                        : "{$locked->request_code} is not approved for delivery.",
                ]);
            }

            foreach ($locked->items()->where('quantity_approved', '>', 0)->get() as $line) {
                $item = InventoryItem::whereKey($line->inventory_item_id)->lockForUpdate()->first();
                $item->increment('qty_on_hand', $line->quantity_approved);

                StockTransaction::create([
                    'inventory_item_id' => $item->id,
                    'user_id' => $receiver->id,
                    'type' => StockTransaction::REQUEST_APPROVAL,
                    'quantity' => $line->quantity_approved,
                    'unit_price' => $item->unit_price > 0 ? $item->unit_price : null,
                    'notes' => "Received {$locked->request_code}",
                ]);
            }

            $locked->update(['status' => InventoryRequest::RECEIVED, 'received_by' => $receiver->id, 'received_at' => now()]);
            $this->log($locked, InventoryRequest::APPROVED, InventoryRequest::RECEIVED, $receiver, null);

            return $locked;
        });

        $this->notifications->requestReceived($locked->fresh(), $receiver);
    }

    public function reject(InventoryRequest $request, User $reviewer, string $reason): void
    {
        [$locked, $log] = DB::transaction(function () use ($request, $reviewer, $reason) {
            $locked = InventoryRequest::whereKey($request->id)->lockForUpdate()->first();
            $this->ensurePending($locked);

            $locked->update([
                'status' => InventoryRequest::REJECTED,
                'rejection_reason' => $reason,
                'controller_remarks' => $reason,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            return [$locked, $this->log($locked, InventoryRequest::PENDING, InventoryRequest::REJECTED, $reviewer, $reason)];
        });

        $this->notifications->requestDecided($locked->fresh(), $log);
    }

    private function log(InventoryRequest $request, ?string $from, string $to, User $user, ?string $remarks): RequestStatusLog
    {
        return RequestStatusLog::create([
            'inventory_request_id' => $request->id,
            'from_status' => $from,
            'to_status' => $to,
            'user_id' => $user->id,
            'remarks' => $remarks,
        ]);
    }

    private function ensurePending(InventoryRequest $request): void
    {
        if ($request->status !== InventoryRequest::PENDING) {
            throw ValidationException::withMessages([
                'request' => "{$request->request_code} has already been {$request->status}.",
            ]);
        }
    }

    private function ensureCanApprove(InventoryRequest $request): void
    {
        if ($request->isApproved()) {
            throw ValidationException::withMessages([
                'request' => "{$request->request_code} has already been approved.",
            ]);
        }

        if ($request->resubmission()->exists()) {
            throw ValidationException::withMessages([
                'request' => "{$request->request_code} was already resubmitted as a new request.",
            ]);
        }
    }

    private function ensureResubmittable(User $user, int $originalId): void
    {
        $original = InventoryRequest::whereKey($originalId)->lockForUpdate()->first();

        if (! $original || $original->requested_by !== $user->id || $original->status !== InventoryRequest::REJECTED) {
            throw ValidationException::withMessages(['request' => 'Only your own rejected requests can be resubmitted.']);
        }

        if ($original->resubmission()->exists()) {
            throw ValidationException::withMessages(['request' => "{$original->request_code} has already been resubmitted."]);
        }
    }
}
