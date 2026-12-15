<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventoryItemRequest;
use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\InventoryRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InventoryRecordController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'location' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:in,low,out,restock'],
            'view' => ['nullable', 'in:archived'],
        ]);
        $archived = ($filters['view'] ?? null) === 'archived';

        $items = InventoryItem::with('category')
            ->when($archived, fn ($q) => $q->archived(), fn ($q) => $q->active())
            ->when($filters['search'] ?? null, function ($q, $term) {
                $q->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%");
                    if (ctype_digit($term)) {
                        $q->orWhere('id', (int) $term);
                    }
                });
            })
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['location'] ?? null, fn ($q, $v) => $q->where('location', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => match ($v) {
                'in' => $q->where('qty_on_hand', '>', 0)->whereColumn('qty_on_hand', '>', 'reorder_level'),
                'low' => $q->where('qty_on_hand', '>', 0)->needsRestock(),
                'out' => $q->where('qty_on_hand', '<=', 0),
                'restock' => $q->needsRestock(),
            })
            ->orderBy('name')
            ->paginate(10)->withQueryString()
            ->through(fn ($i) => [
                'id' => $i->id,
                'name' => $i->name,
                'category_id' => $i->category_id,
                'category' => $i->category?->name,
                'location' => $i->location,
                'unit_price' => $i->unit_price,
                'qty_on_hand' => $i->qty_on_hand,
                'unit' => $i->unit,
                'reorder_level' => $i->reorder_level,
                'status' => $i->status,
                'archived_at' => $i->archived_at?->toIso8601String(),
                'updated_at' => $i->updated_at->toDateString(),
            ]);

        return Inertia::render('InventoryRecords/Index', [
            'items' => $items,
            'filters' => ['search' => $filters['search'] ?? '', 'category' => $filters['category'] ?? '', 'location' => $filters['location'] ?? '', 'status' => $filters['status'] ?? '', 'view' => $archived ? 'archived' : ''],
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'locations' => InventoryItem::locations(),
            'stats' => [
                'total' => InventoryItem::active()->count(),
                'low' => InventoryItem::active()->where('qty_on_hand', '>', 0)->needsRestock()->count(),
                'archived' => InventoryItem::archived()->count(),
                'out' => InventoryItem::active()->where('qty_on_hand', '<=', 0)->count(),
            ],
        ]);
    }

    public function store(InventoryItemRequest $request)
    {
        $item = InventoryItem::create($request->validated());

        return back()->with('success', "{$item->name} added.");
    }

    public function update(InventoryItemRequest $request, InventoryItem $inventoryItem)
    {
        abort_if($inventoryItem->archived_at !== null, 404);
        $inventoryItem->update($request->validated());

        return back()->with('success', "{$inventoryItem->name} updated.");
    }

    /** Hides the item from daily use. Nothing is deleted, so reports and past requests stay complete. */
    public function archive(InventoryItem $inventoryItem)
    {
        $pending = InventoryRequest::pending()
            ->whereHas('items', fn ($q) => $q->where('inventory_item_id', $inventoryItem->id))
            ->orderBy('id')->pluck('request_code');

        if ($pending->isNotEmpty()) {
            throw ValidationException::withMessages([
                'archive' => "{$inventoryItem->name} is in a pending request ({$pending->implode(', ')}). Approve or reject it first.",
            ]);
        }

        if (! $inventoryItem->archived_at) {
            $inventoryItem->forceFill(['archived_at' => now()])->save();
        }

        return back()->with('success', "{$inventoryItem->name} archived. You can restore it from the Archived tab.");
    }

    public function restore(InventoryItem $inventoryItem)
    {
        $inventoryItem->forceFill(['archived_at' => null])->save();

        return back()->with('success', "{$inventoryItem->name} restored.");
    }
}
