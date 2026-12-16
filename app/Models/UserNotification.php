<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserNotification extends Model
{
    public const SUBMITTED = 'request_submitted';
    public const APPROVED = 'request_approved';
    public const REJECTED = 'request_rejected';
    public const FOR_DELIVERY = 'request_for_delivery';
    public const RECEIVED = 'request_received';

    protected $fillable = ['user_id', 'inventory_request_id', 'type', 'title', 'message', 'dedupe_key', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function request()
    {
        return $this->belongsTo(InventoryRequest::class, 'inventory_request_id');
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'message' => $this->message,
            'request_id' => $this->inventory_request_id,
            'request_code' => $this->request?->request_code,
            'read' => $this->read_at !== null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
