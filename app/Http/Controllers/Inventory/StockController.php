<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\StockMovementRequest;
use App\Models\InventoryItem;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Services\StockService;
use Inertia\Inertia;
use Inertia\Response;

class StockController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function stockInIndex(): Response
    {
        return $this->page('Stock/In', StockTransaction::STOCK_IN);
    }

    public function stockOutIndex(): Response
    {
        return $this->page('Stock/Out', StockTransaction::STOCK_OUT);
    }

    public function stockIn(StockMovementRequest $request)
    {
        return $this->move($request, StockTransaction::STOCK_IN);
    }

    public function stockOut(StockMovementRequest $request)
    {
        return $this->move($request, StockTransaction::STOCK_OUT);
    }

    private function page(string $component, string $type): Response
    {
        return Inertia::render($component, [
            'items' => InventoryItem::active()->orderBy('name')->get(['id', 'branch_id', 'name', 'unit', 'qty_on_hand', 'unit_price', 'location']),
            'suppliers' => $type === StockTransaction::STOCK_IN ? Supplier::active()->orderBy('name')->get(['id', 'name']) : [],
            'transactions' => $this->stock->recent($type),
        ]);
    }

    private function move(StockMovementRequest $request, string $type)
    {
        $data = $request->validated();

        $item = $this->stock->move($request->user(), $data['inventory_item_id'], (float) $data['quantity'], $type, $data['notes'] ?? null, isset($data['unit_price']) ? (float) $data['unit_price'] : null, $data['supplier_id'] ?? null);

        $verb = $type === StockTransaction::STOCK_IN ? 'received' : 'used';

        return back()->with('success', "{$data['quantity']} {$item->unit} of {$item->name} {$verb}. On hand: {$item->qty_on_hand} {$item->unit}.");
    }
}
