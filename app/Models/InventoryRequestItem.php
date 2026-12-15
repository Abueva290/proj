<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryRequestItem extends Model
{
    protected $fillable = ['inventory_request_id', 'inventory_item_id', 'quantity_requested', 'quantity_approved'];

    protected function casts(): array
    {
        return ['quantity_requested' => 'float', 'quantity_approved' => 'float'];
    }

    /** True when the Controller approved a different quantity than requested. */
    public function wasAdjusted(): bool
    {
        return $this->quantity_approved !== null && $this->quantity_approved !== $this->quantity_requested;
    }

    public function request()
    {
        return $this->belongsTo(InventoryRequest::class, 'inventory_request_id');
    }

    public function item()
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}