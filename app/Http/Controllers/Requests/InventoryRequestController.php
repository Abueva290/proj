<?php

namespace App\Http\Controllers\Requests;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitInventoryRequest;
use App\Models\InventoryItem;
use App\Models\InventoryRequest;
use App\Services\InventoryRequestService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InventoryRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,approved,received,rejected'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $requests = InventoryRequest::with(['items.item.branch', 'requester'])
            ->where('requested_by', $request->user()->id)
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->whereLike('request_code', "%{$term}%"))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->latest()->latest('id')
            ->paginate(10)->withQueryString()
            ->through(fn ($r) => $r->toPayload());

        return Inertia::render('Requests/Index', [
            'requests' => $requests,
            'filters' => [
                'q' => $filters['q'] ?? '',
                'status' => $filters['status'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
            'items' => InventoryItem::active()->orderBy('name')->get(['id', 'branch_id', 'name', 'unit']),
        ]);
    }

    public function store(SubmitInventoryRequest $request, InventoryRequestService $service)
    {
        $created = $service->create($request->user(), $request->validated('items'), $request->validated('notes'), $request->validated('resubmit_of'));

        return back()->with('success', "Request {$created->request_code} submitted.");
    }
}
