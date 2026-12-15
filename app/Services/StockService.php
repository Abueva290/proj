<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function move(User $user, int $itemId, float $quantity, string $type, ?string $notes, ?float $unitPrice = null, ?int $supplierId = null): InventoryItem
    {
        return DB::transaction(function () use ($user, $itemId, $quantity, $type, $notes, $unitPrice, $supplierId) {
            $item = InventoryItem::whereKey($itemId)->lockForUpdate()->firstOrFail();

            if ($type === StockTransaction::STOCK_OUT) {
                if ($quantity > $item->qty_on_hand) {
                    throw ValidationException::withMessages([
                        'quantity' => "Only {$item->qty_on_hand} {$item->unit} of {$item->name} on hand.",
                    ]);
                }
                $item->decrement('qty_on_hand', $quantity);
            } else {
                // The latest delivery price becomes the item's current price.
                $item->increment('qty_on_hand', $quantity, $unitPrice !== null ? ['unit_price' => $unitPrice] : []);
            }

            StockTransaction::create([
                'inventory_item_id' => $item->id,
                'user_id' => $user->id,
                'supplier_id' => $supplierId,
                'type' => $type,
                'quantity' => $quantity,
                'unit_price' => $unitPrice ?? ($item->unit_price > 0 ? $item->unit_price : null),
                'notes' => $notes,
            ]);

            return $item->refresh();
        });
    }

    public function recent(string $type, int $limit = 10): array
    {
        return StockTransaction::with(['item.branch', 'user', 'supplier'])
            ->where('type', $type)
            ->latest()->latest('id')->limit($limit)->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'item' => $t->item->name,
                'unit' => $t->item->unit,
                'branch' => $t->item->branch?->name,
                'location' => $t->item->location,
                'quantity' => $t->quantity,
                'unit_price' => $t->unit_price,
                'amount' => $t->amount,
                'notes' => $t->notes,
                'supplier' => $t->supplier?->name,
                'user' => $t->user->name,
                'created_at' => $t->created_at->toIso8601String(),
            ])->all();
    }
}
