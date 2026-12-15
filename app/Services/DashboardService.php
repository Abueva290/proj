<?php

namespace App\Services;

use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\InventoryRequest;
use App\Models\StockTransaction;
use App\Models\User;
use App\Support\LocalDate;

class DashboardService
{
    public function __construct(private ChartService $charts) {}

    public function staff(User $user): array
    {
        $mine = InventoryRequest::where('requested_by', $user->id);
        $counts = (clone $mine)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'stats' => [
                'submitted' => (int) $counts->sum(),
                'this_week' => (clone $mine)->where('created_at', '>=', now()->startOfWeek())->count(),
                'pending' => (int) ($counts[InventoryRequest::PENDING] ?? 0),
                'approved' => (int) ($counts[InventoryRequest::APPROVED] ?? 0),
                'rejected' => (int) ($counts[InventoryRequest::REJECTED] ?? 0),
            ],
            'recent' => (clone $mine)->with(['items.item.branch', 'requester'])->latest()->latest('id')->limit(6)->get()
                ->map(fn ($r) => $r->toPayload()),
            'activity' => StockTransaction::with('item.branch')->where('user_id', $user->id)
                ->latest()->latest('id')->limit(5)->get()
                ->map(fn ($t) => $this->movement($t)),
            'items' => InventoryItem::active()->orderBy('name')->get(['id', 'branch_id', 'name', 'unit', 'qty_on_hand']),
            'nextCode' => InventoryRequest::nextCode(),
        ];
    }

    public function controller(): array
    {
        $pending = InventoryRequest::pending();

        return [
            'charts' => $this->charts->dashboard(),
            'stats' => [
                'pending' => (clone $pending)->count(),
                'oldest_pending_date' => (clone $pending)->oldest()->first()?->created_at?->toDateString(),
                'approved_today' => InventoryRequest::where('status', InventoryRequest::APPROVED)->where('reviewed_at', '>=', LocalDate::today()->utc())->count(),
                'rejected' => InventoryRequest::where('status', InventoryRequest::REJECTED)->where('reviewed_at', '>=', now()->subDays(30))->count(),
                'low_stock' => InventoryItem::active()->needsRestock()->count(),
            ],
            'queue' => (clone $pending)->with(['items.item.branch', 'requester'])->orderBy('created_at')->orderBy('id')->limit(50)->get()
                ->map(fn ($r) => $r->toPayload()),
            'lowStock' => InventoryItem::active()->with('branch')->needsRestock()
                ->orderByRaw('qty_on_hand / CASE WHEN reorder_level < 1 THEN 1 ELSE reorder_level END')
                ->limit(5)->get()
                ->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'branch' => $i->branch?->name, 'location' => $i->location, 'qty_on_hand' => $i->qty_on_hand, 'unit' => $i->unit, 'status' => $i->status]),
        ];
    }

    public function supervisor(User $user): array
    {
        $items = InventoryItem::active()->with(['category', 'branch'])->orderBy('name')->limit(200)->get();
        $mine = InventoryRequest::where('requested_by', $user->id);

        return [
            'charts' => $this->charts->dashboard(),
            'stats' => [
                'total_items' => $items->count(),
                'low' => $items->where('status', InventoryItem::LOW_STOCK)->count(),
                'out' => $items->where('status', InventoryItem::OUT_OF_STOCK)->count(),
                'in' => $items->where('status', InventoryItem::IN_STOCK)->count(),
                'my_pending' => (clone $mine)->pending()->count(),
            ],
            'items' => $items->map(fn ($i) => [
                'id' => $i->id,
                'name' => $i->name,
                'category' => $i->category?->name,
                'branch' => $i->branch?->name,
                'location' => $i->location,
                'qty_on_hand' => $i->qty_on_hand,
                'unit' => $i->unit,
                'reorder_level' => $i->reorder_level,
                'status' => $i->status,
            ])->values(),
            'categories' => Category::orderBy('name')->pluck('name'),
            'movements' => StockTransaction::with(['item.branch', 'user'])->latest()->latest('id')->limit(8)->get()
                ->map(fn ($t) => $this->movement($t) + ['user' => $t->user->name]),
            'myRequests' => (clone $mine)->with(['items.item.branch', 'requester'])->latest()->latest('id')->limit(5)->get()
                ->map(fn ($r) => $r->toPayload()),
        ];
    }

    private function movement(StockTransaction $t): array
    {
        return [
            'id' => $t->id,
            'type' => $t->type,
            'item' => $t->item->name,
            'branch' => $t->item->branch?->name,
            'unit' => $t->item->unit,
            'quantity' => $t->quantity,
            'notes' => $t->notes,
            'created_at' => $t->created_at->toIso8601String(),
        ];
    }
}
