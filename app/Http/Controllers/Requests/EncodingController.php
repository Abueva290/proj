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

class EncodingController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->validate(['status' => ['nullable', 'in:pending,approved,received,rejected']])['status'] ?? '';

        return Inertia::render('Requests/Encoding', [
            'items' => InventoryItem::active()->orderBy('name')->get(['id', 'branch_id', 'name', 'unit', 'qty_on_hand']),
            'status' => $status,
            'nextCode' => InventoryRequest::nextCode(),
            'recent' => InventoryRequest::with(['items.item.branch', 'requester'])
                ->where('requested_by', $request->user()->id)
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest()->latest('id')
                ->paginate(8)->withQueryString()
                ->through(fn ($r) => $r->toPayload()),
        ]);
    }

    public function store(SubmitInventoryRequest $request, InventoryRequestService $service)
    {
        $created = $service->create($request->user(), $request->validated('items'), $request->validated('notes'), $request->validated('resubmit_of'));

        return back()->with('success', "Request {$created->request_code} encoded and sent for approval.");
    }
}
