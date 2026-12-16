<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryRequest extends Model
{
    public const PENDING = 'pending';
    /** Approved by the Controller and on its way to the branch. Stock is added only when it is received. */
    public const APPROVED = 'approved';
    public const RECEIVED = 'received';
    public const REJECTED = 'rejected';

    protected $fillable = [
        'request_code', 'requested_by', 'status', 'total_items_count', 'total_qty',
        'notes', 'rejection_reason', 'controller_remarks', 'reviewed_by', 'reviewed_at', 'received_by', 'received_at', 'resubmitted_from_id',
    ];

    protected function casts(): array
    {
        return ['total_qty' => 'float', 'reviewed_at' => 'datetime', 'received_at' => 'datetime'];
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function statusLogs()
    {
        return $this->hasMany(RequestStatusLog::class)->orderBy('created_at')->orderBy('id');
    }

    public function resubmittedFrom()
    {
        return $this->belongsTo(self::class, 'resubmitted_from_id');
    }

    public function resubmission()
    {
        return $this->hasOne(self::class, 'resubmitted_from_id');
    }

    public function items()
    {
        return $this->hasMany(InventoryRequestItem::class);
    }

    /** The branch the requested items belong to. Requests made before branches existed may cover more than one. */
    public function branchName(): string
    {
        $this->loadMissing('items.item.branch');

        return $this->items->map(fn ($l) => $l->item?->branch?->name)->filter()->unique()->implode(', ') ?: 'No branch';
    }

    public function scopeForBranch($query, $branchId)
    {
        return $query->whereHas('items.item', fn ($q) => $q->where('branch_id', $branchId));
    }

    public function scopePending($query)
    {
        return $query->where('status', self::PENDING);
    }

    /** Not finished yet: waiting for a decision or for the delivery. */
    public function scopeOpen($query)
    {
        return $query->whereIn('status', [self::PENDING, self::APPROVED]);
    }

    public function isApproved(): bool
    {
        return in_array($this->status, [self::APPROVED, self::RECEIVED], true);
    }

    public static function nextCode(): string
    {
        $year = now()->year;
        $prefix = "IR-{$year}-";

        $last = static::where('request_code', 'like', $prefix.'%')
            ->orderByDesc('request_code')
            ->value('request_code');

        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'request_code' => $this->request_code,
            'branch' => $this->branchName(),
            'date' => $this->created_at?->toDateString(),
            'status' => $this->status,
            'items_count' => $this->total_items_count,
            'total_qty' => $this->total_qty,
            'notes' => $this->notes,
            'rejection_reason' => $this->rejection_reason,
            'controller_remarks' => $this->controller_remarks,
            'requester' => $this->relationLoaded('requester') ? $this->requester?->name : null,
            'reviewed_at' => $this->reviewed_at?->toDateTimeString(),
            'approved_at' => $this->isApproved() ? $this->reviewed_at?->toIso8601String() : null,
            'received_at' => $this->received_at?->toIso8601String(),
            'receiver' => $this->relationLoaded('receiver') ? $this->receiver?->name : null,
            'items' => $this->relationLoaded('items')
                ? $this->items->map(fn ($l) => [
                    'id' => $l->id,
                    'name' => $l->item?->name,
                    'location' => $l->item?->location,
                    'on_hand' => $l->item?->qty_on_hand,
                    'unit' => $l->item?->unit,
                    'quantity' => $l->quantity_requested,
                    'quantity_approved' => $l->quantity_approved,
                ])->values()
                : [],
        ];
    }
}
