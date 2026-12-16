<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryRequest;
use App\Models\StockTransaction;
use App\Models\User;
use App\Support\LocalDate;

class ReportService
{
    public const TYPES = ['stock', 'movement', 'requests'];

    public const LEVELS = [
        'in' => InventoryItem::IN_STOCK,
        'low' => InventoryItem::LOW_STOCK,
        'out' => InventoryItem::OUT_OF_STOCK,
    ];

    public const MOVEMENT_LABELS = [
        StockTransaction::STOCK_IN => 'Stock In',
        StockTransaction::STOCK_OUT => 'Stock Out',
        StockTransaction::REQUEST_APPROVAL => 'Request Delivery',
    ];

    public function build(User $user, array $filters): array
    {
        return match ($filters['type']) {
            'movement' => $this->movement($filters),
            'requests' => $this->requests($user, $filters),
            default => $this->stock($filters),
        };
    }

    private function stock(array $filters): array
    {
        $all = InventoryItem::active()->with(['category', 'branch'])
            ->when($filters['branch'], fn ($q, $v) => $q->where('branch_id', $v))
            ->when($filters['category'], fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['location'], fn ($q, $v) => $q->where('location', $v))
            ->orderBy('name')->get()
            ->map(fn ($i) => [
                'id' => $i->id,
                'name' => $i->name,
                'category' => $i->category?->name,
                'branch' => $i->branch?->name,
                'location' => $i->location,
                'unit' => $i->unit,
                'qty_on_hand' => $i->qty_on_hand,
                'reorder_level' => $i->reorder_level,
                'unit_price' => $i->unit_price,
                'value' => round($i->qty_on_hand * $i->unit_price, 2),
                'status' => $i->status,
            ]);
        $rows = $filters['level'] ? $all->where('status', self::LEVELS[$filters['level']]) : $all;

        return [
            'rows' => $rows->values()->all(),
            // KPIs cover every item in the chosen category and location, so clicking one never changes the others.
            'kpis' => [
                ['key' => '', 'label' => 'Total Items', 'value' => $all->count()],
                ['key' => 'low', 'label' => 'Low Stock', 'value' => $all->where('status', InventoryItem::LOW_STOCK)->count()],
                ['key' => 'out', 'label' => 'Out of Stock', 'value' => $all->where('status', InventoryItem::OUT_OF_STOCK)->count()],
                ['key' => null, 'label' => 'Stock Value', 'value' => round($all->sum('value'), 2), 'money' => true],
            ],
        ];
    }

    private function movement(array $filters): array
    {
        $all = StockTransaction::with(['item.branch', 'user', 'supplier'])
            ->whereBetween('created_at', [LocalDate::startOfDay($filters['from']), LocalDate::endOfDay($filters['to'])])
            ->when($filters['branch'], fn ($q, $v) => $q->whereHas('item', fn ($i) => $i->where('branch_id', $v)))
            ->when($filters['supplier'], fn ($q, $v) => $q->where('supplier_id', $v))
            ->orderBy('created_at')->orderBy('id')->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'at' => $t->created_at->toIso8601String(),
                'item' => $t->item->name,
                'branch' => $t->item->branch?->name,
                'location' => $t->item->location,
                'type' => $t->type,
                'quantity' => $t->quantity,
                'unit' => $t->item->unit,
                'unit_price' => $t->unit_price,
                'amount' => $t->amount,
                'by' => $t->user->name,
                'supplier' => $t->supplier?->name,
                'notes' => $t->notes,
            ]);

        $rows = $filters['movement'] ? $all->where('type', $filters['movement']) : $all;
        $kpi = fn (string $type, string $label) => [
            'key' => $type,
            'label' => $label,
            'value' => round($all->where('type', $type)->sum('amount'), 2),
            'count' => $all->where('type', $type)->count(),
            'money' => true,
        ];

        return [
            'rows' => $rows->values()->all(),
            'kpis' => [
                ['key' => '', 'label' => 'All Movements', 'value' => $all->count()],
                $kpi(StockTransaction::STOCK_IN, 'Stock In Cost'),
                $kpi(StockTransaction::REQUEST_APPROVAL, 'Delivered Cost'),
                $kpi(StockTransaction::STOCK_OUT, 'Stock Out Cost'),
            ],
        ];
    }

    private function requests(User $user, array $filters): array
    {
        $all = InventoryRequest::with(['items.item.branch', 'requester', 'reviewer'])
            // Supervisors may only see their own requests, the same rule as the request pages.
            ->when($filters['branch'], fn ($q, $v) => $q->forBranch($v))
            ->when(! $user->hasRole(User::ROLE_CONTROLLER), fn ($q) => $q->where('requested_by', $user->id))
            ->whereBetween('created_at', [LocalDate::startOfDay($filters['from']), LocalDate::endOfDay($filters['to'])])
            ->orderBy('created_at')->orderBy('id')->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'request_code' => $r->request_code,
                'branch' => $r->branchName(),
                'at' => $r->created_at->toIso8601String(),
                'requester' => $r->requester?->name,
                'items_count' => $r->total_items_count,
                'qty_requested' => $r->total_qty,
                'qty_approved' => $r->isApproved() ? (float) $r->items->sum('quantity_approved') : null,
                'status' => $r->status,
                'reviewer' => $r->reviewer?->name,
                'reviewed_at' => $r->reviewed_at?->toIso8601String(),
            ]);
        $rows = $filters['status'] ? $all->where('status', $filters['status']) : $all;

        return [
            'rows' => $rows->values()->all(),
            'kpis' => [
                ['key' => '', 'label' => 'All Requests', 'value' => $all->count()],
                ['key' => 'pending', 'label' => 'Pending', 'value' => $all->where('status', InventoryRequest::PENDING)->count()],
                ['key' => 'approved', 'label' => 'For Delivery', 'value' => $all->where('status', InventoryRequest::APPROVED)->count()],
                ['key' => 'received', 'label' => 'Received', 'value' => $all->where('status', InventoryRequest::RECEIVED)->count()],
                ['key' => 'rejected', 'label' => 'Rejected', 'value' => $all->where('status', InventoryRequest::REJECTED)->count()],
            ],
        ];
    }
}
