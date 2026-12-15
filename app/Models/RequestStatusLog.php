<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestStatusLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['inventory_request_id', 'from_status', 'to_status', 'user_id', 'remarks'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function request()
    {
        return $this->belongsTo(InventoryRequest::class, 'inventory_request_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
