<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    public const IN_STOCK = 'In Stock';
    public const LOW_STOCK = 'Low Stock';
    public const OUT_OF_STOCK = 'Out of Stock';

    protected $fillable = ['name', 'category_id', 'branch_id', 'location', 'qty_on_hand', 'unit', 'unit_price', 'reorder_level'];

    protected $appends = ['status'];

    protected function casts(): array
    {
        return [
            'qty_on_hand' => 'float',
            'unit_price' => 'float',
            'reorder_level' => 'float',
            'archived_at' => 'datetime',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function transactions()
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function getStatusAttribute(): string
    {
        if ($this->qty_on_hand <= 0) {
            return self::OUT_OF_STOCK;
        }

        return $this->qty_on_hand <= $this->reorder_level ? self::LOW_STOCK : self::IN_STOCK;
    }

    /** Storage locations already in use, for suggestions and filters. */
    public static function locations(): array
    {
        return static::active()->whereNotNull('location')->where('location', '!=', '')->distinct()->orderBy('location')->pluck('location')->all();
    }

    /** Items in daily use. Archived items are hidden everywhere except their history. */
    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }

    public function scopeNeedsRestock($query)
    {
        return $query->whereColumn('qty_on_hand', '<=', 'reorder_level');
    }
}
