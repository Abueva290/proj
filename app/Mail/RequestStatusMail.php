<?php

namespace App\Mail;

use App\Models\InventoryRequest;
use App\Models\UserNotification;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RequestStatusMail extends Mailable
{
    public function __construct(
        public InventoryRequest $inventoryRequest,
        public string $event,
        public ?string $recipientName = null,
        public bool $forSupervisor = false,
    ) {}

    public static function subjectFor(string $event, InventoryRequest $request, bool $forSupervisor = false): string
    {
        if ($forSupervisor && $event !== UserNotification::SUBMITTED) {
            return "Request {$request->request_code} ".($event === UserNotification::APPROVED ? 'approved' : 'rejected');
        }

        return match ($event) {
            UserNotification::SUBMITTED => "New request awaiting approval: {$request->request_code}",
            UserNotification::APPROVED => "Your request {$request->request_code} has been approved",
            default => "Your request {$request->request_code} was rejected",
        };
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: self::subjectFor($this->event, $this->inventoryRequest, $this->forSupervisor));
    }

    public function content(): Content
    {
        $request = $this->inventoryRequest->loadMissing(['items.item.branch', 'requester', 'reviewer']);

        return new Content(
            view: 'emails.request',
            text: 'emails.request-text',
            with: [
                'request' => $request,
                'event' => $this->event,
                'name' => $this->recipientName,
                'forSupervisor' => $this->forSupervisor && $this->event !== UserNotification::SUBMITTED,
                'branch' => config('lemongrass.business_name').' - '.$request->branchName(),
                'url' => route('requests.show', $request),
                'logo' => public_path('images/lemongrass-logo-email.jpg'),
            ],
        );
    }
}
