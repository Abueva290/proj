<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryRequest;
use App\Services\InventoryRequestService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Approved requests on their way to a branch. Staff mark them as received when the items arrive. */
class DeliveryController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:approved,received'],
            'branch' => ['nullable', 'integer'],
        ]);
        $status = $filters['status'] ?? InventoryRequest::APPROVED;

        return Inertia::render('Deliveries/Index', [
            'deliveries' => InventoryRequest::with(['items.item.branch', 'requester', 'receiver'])
                ->where('status', $status)
                ->when($filters['branch'] ?? null, fn ($q, $v) => $q->forBranch($v))
                // The oldest approval is the next delivery to expect; received ones are listed newest first.
                ->orderBy($status === InventoryRequest::APPROVED ? 'reviewed_at' : 'received_at', $status === InventoryRequest::APPROVED ? 'asc' : 'desc')
                ->orderByDesc('id')
                ->paginate(10)->withQueryString()
                ->through(fn ($r) => $r->toPayload()),
            'status' => $status,
            'branch' => $filters['branch'] ?? '',
            'waiting' => InventoryRequest::where('status', InventoryRequest::APPROVED)->count(),
        ]);
    }

    public function receive(InventoryRequest $inventoryRequest, InventoryRequestService $service, Request $request)
    {
        $service->receive($inventoryRequest, $request->user());

        return back()->with('success', "{$inventoryRequest->request_code} received. The items were added to stock.");
    }
}
