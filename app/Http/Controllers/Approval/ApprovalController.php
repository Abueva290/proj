<?php

namespace App\Http\Controllers\Approval;

use App\Http\Controllers\Controller;
use App\Models\InventoryRequest;
use App\Services\InventoryRequestService;
use App\Support\LocalDate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->query('status', 'pending');
        abort_unless(in_array($status, ['pending', 'approved', 'received', 'rejected', 'all'], true), 404);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'reviewed' => ['nullable', 'in:today,30d'],
        ]);

        $requests = InventoryRequest::with(['items.item.branch', 'requester'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(function ($w) use ($term) {
                $w->whereLike('request_code', "%{$term}%")
                    ->orWhereHas('requester', fn ($r) => $r->whereLike('name', "%{$term}%"));
            }))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($filters['reviewed'] ?? null, fn ($q, $v) => $q->where('reviewed_at', '>=', $v === 'today' ? LocalDate::today()->utc() : now()->subDays(30)))
            ->orderBy('created_at')->orderBy('id')
            ->paginate(10)->withQueryString()
            ->through(fn ($r) => $r->toPayload());

        return Inertia::render('Approval/Index', [
            'requests' => $requests,
            'status' => $status,
            'filters' => [
                'q' => $filters['q'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
                'reviewed' => $filters['reviewed'] ?? '',
            ],
            'pendingCount' => InventoryRequest::pending()->count(),
        ]);
    }

    public function approve(InventoryRequest $inventoryRequest, InventoryRequestService $service, Request $request)
    {
        Gate::authorize('review', $inventoryRequest);
        $data = $request->validate([
            'remarks' => ['nullable', 'string', 'max:500'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['required', 'integer', 'distinct', Rule::exists('inventory_request_items', 'id')->where('inventory_request_id', $inventoryRequest->id)],
            'items.*.quantity' => ['required', 'numeric', 'min:0', 'max:100000'],
        ], [
            'items.*.quantity.required' => 'Enter a quantity, or 0 to leave the item out.',
            'items.*.quantity.min' => 'The quantity cannot be negative.',
        ]);
        $quantities = collect($data['items'] ?? [])->mapWithKeys(fn ($l) => [$l['id'] => (float) $l['quantity']])->all();
        $service->approve($inventoryRequest, $request->user(), $data['remarks'] ?? null, $quantities);

        return back()->with('success', "{$inventoryRequest->request_code} approved and now for delivery. The requester and supervisors were notified.");
    }

    public function reject(InventoryRequest $inventoryRequest, InventoryRequestService $service, Request $request)
    {
        Gate::authorize('review', $inventoryRequest);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $service->reject($inventoryRequest, $request->user(), $data['reason']);

        return back()->with('success', "{$inventoryRequest->request_code} rejected and the requester and supervisors were notified.");
    }

    public function bulkApprove(Request $request, InventoryRequestService $service)
    {
        $ids = $this->bulkIds($request);

        return $this->runBulk($ids, 'approved', fn ($r) => $service->approve($r, $request->user()));
    }

    public function bulkReject(Request $request, InventoryRequestService $service)
    {
        $ids = $this->bulkIds($request);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];

        return $this->runBulk($ids, 'rejected', fn ($r) => $service->reject($r, $request->user(), $reason));
    }

    private function bulkIds(Request $request): array
    {
        return $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:50'],
            'ids.*' => ['integer', 'exists:inventory_requests,id'],
        ], ['ids.required' => 'Select at least one request.'])['ids'];
    }

    private function runBulk(array $ids, string $verb, callable $action)
    {
        $done = 0;
        $skipped = 0;

        foreach (InventoryRequest::whereIn('id', $ids)->orderBy('id')->get() as $inventoryRequest) {
            Gate::authorize('review', $inventoryRequest);

            try {
                $action($inventoryRequest);
                $done++;
            } catch (ValidationException) {
                $skipped++;
            }
        }

        $message = "{$done} request".($done === 1 ? '' : 's')." {$verb}.";
        if ($skipped) {
            $message .= " {$skipped} skipped (already reviewed).";
        }

        return back()->with('success', $message);
    }
}
