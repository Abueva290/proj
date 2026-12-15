<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = ['name', 'contact_person', 'phone', 'email', 'address'];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }

    public function deliveries()
    {
        return $this->hasMany(StockTransaction::class)->where('type', StockTransaction::STOCK_IN);
    }

    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }
}
