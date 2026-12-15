<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockTransaction extends Model
{
    public const STOCK_IN = 'stock_in';
    public const STOCK_OUT = 'stock_out';
    public const REQUEST_APPROVAL = 'request_approval';

    protected $fillable = ['inventory_item_id', 'user_id', 'supplier_id', 'type', 'quantity', 'unit_price', 'notes'];

    protected function casts(): array
    {
        return ['quantity' => 'float', 'unit_price' => 'float'];
    }

    /** Quantity x unit price, or null for entries saved before prices were recorded. */
    public function getAmountAttribute(): ?float
    {
        return $this->unit_price === null ? null : round($this->quantity * $this->unit_price, 2);
    }

    public function item()
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /** Only deliveries (Stock In) have a supplier. */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
