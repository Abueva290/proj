<?php

namespace App\Services;

use App\Jobs\SendRequestEmail;
use App\Mail\RequestStatusMail;
use App\Models\EmailLog;
use App\Models\InventoryRequest;
use App\Models\RequestStatusLog;
use App\Models\User;
use App\Models\UserNotification;
use Throwable;

class NotificationService
{
    public function requestSubmitted(InventoryRequest $request, RequestStatusLog $log): void
    {
        $request->loadMissing('requester');
        $title = "New request {$request->request_code}";
        $message = "{$request->requester?->name} submitted {$request->request_code} ({$request->total_items_count} item".($request->total_items_count === 1 ? '' : 's').') for approval.';

        $controllers = User::where('role', User::ROLE_CONTROLLER)->orderBy('id')->get();

        foreach ($controllers as $controller) {
            $this->deliver($controller, $controller->email, $request, UserNotification::SUBMITTED, $log, $title, $message);
        }

        $known = $controllers->pluck('email')->filter()->map(fn ($email) => strtolower($email));

        foreach (collect(config('lemongrass.extra_controller_emails', []))->unique(fn ($email) => strtolower($email)) as $email) {
            if (! $known->contains(strtolower($email))) {
                $this->deliver(null, $email, $request, UserNotification::SUBMITTED, $log, $title, $message);
            }
        }
    }

    public function requestDecided(InventoryRequest $request, RequestStatusLog $log): void
    {
        $request->loadMissing(['requester', 'reviewer']);
        $requester = $request->requester;
        $approved = $request->status === InventoryRequest::APPROVED;
        $type = $approved ? UserNotification::APPROVED : UserNotification::REJECTED;
        $adjusted = $approved && $request->items()->get()->contains(fn ($line) => $line->wasAdjusted());
        $title = $approved ? "Request {$request->request_code} approved" : "Request {$request->request_code} rejected";
        $message = $approved
            ? "{$request->request_code} was approved".($adjusted ? ' with adjusted quantities' : '').' and is now for delivery. Stock is added once it is received.'
            : "{$request->request_code} was rejected. Reason: {$request->rejection_reason}";

        if ($requester) {
            $this->deliver($requester, $requester->email, $request, $type, $log, $title, $message);
        }

        $verb = $approved ? 'approved' : 'rejected';
        $supervisorMessage = "{$requester?->name} submitted {$request->request_code}. {$request->reviewer?->name} {$verb} it."
            .($approved ? ($adjusted ? ' Some quantities were adjusted.' : '') : " Reason: {$request->rejection_reason}");

        $supervisors = User::where('role', User::ROLE_SUPERVISOR)
            ->when($requester, fn ($query) => $query->whereKeyNot($requester->id))
            ->orderBy('id')
            ->get();

        foreach ($supervisors as $supervisor) {
            $this->deliver($supervisor, $supervisor->email, $request, $type, $log, $title, $supervisorMessage, true);
        }

        if ($approved) {
            $this->ring(User::where('role', User::ROLE_STAFF)->whereKeyNot($request->requested_by)->get(), $request, UserNotification::FOR_DELIVERY,
                "Delivery expected: {$request->request_code}", "{$request->request_code} for {$request->branchName()} was approved. Mark it as received in Deliveries when it arrives.");
        }
    }

    /** Bell only: tells the people who are waiting that the items arrived. */
    public function requestReceived(InventoryRequest $request, User $receiver): void
    {
        $users = User::where('role', User::ROLE_CONTROLLER)->orWhere('id', $request->requested_by)->get();
        $this->ring($users->where('id', '!=', $receiver->id), $request, UserNotification::RECEIVED,
            "Request {$request->request_code} received", "{$receiver->name} received {$request->request_code} for {$request->branchName()}. The items were added to stock.");
    }

    private function ring(iterable $users, InventoryRequest $request, string $type, string $title, string $message): void
    {
        foreach ($users as $user) {
            try {
                UserNotification::firstOrCreate(
                    ['dedupe_key' => "{$type}:{$request->id}:u{$user->id}"],
                    ['user_id' => $user->id, 'inventory_request_id' => $request->id, 'type' => $type, 'title' => $title, 'message' => $message],
                );
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    private function deliver(?User $user, ?string $email, InventoryRequest $request, string $type, RequestStatusLog $log, string $title, string $message, bool $forSupervisor = false): void
    {
        try {
            $key = $type.':'.$log->id.':'.($user ? 'u'.$user->id : 'e'.md5(strtolower((string) $email)));

            if ($user) {
                UserNotification::firstOrCreate(
                    ['dedupe_key' => $key],
                    [
                        'user_id' => $user->id,
                        'inventory_request_id' => $request->id,
                        'type' => $type,
                        'title' => $title,
                        'message' => $message,
                    ],
                );
            }

            $mail = EmailLog::firstOrCreate(
                ['dedupe_key' => $key],
                [
                    'user_id' => $user?->id,
                    'inventory_request_id' => $request->id,
                    'event' => $type,
                    'to_email' => $email ?: null,
                    'subject' => RequestStatusMail::subjectFor($type, $request, $forSupervisor),
                    'status' => $email ? EmailLog::PENDING : EmailLog::SKIPPED,
                    'last_error' => $email ? null : 'No email address is saved for this user.',
                ],
            );

            if ($mail->wasRecentlyCreated && $mail->status === EmailLog::PENDING) {
                SendRequestEmail::dispatch($mail->id);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
