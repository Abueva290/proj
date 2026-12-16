<?php

namespace App\Http\Controllers\Requests;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RequestDetailController extends Controller
{
    public function show(Request $request, InventoryRequest $inventoryRequest): Response
    {
        Gate::authorize('view', $inventoryRequest);

        $inventoryRequest->load(['items.item.branch', 'requester', 'reviewer', 'receiver', 'statusLogs.user', 'resubmission', 'resubmittedFrom']);
        $user = $request->user();

        $canResubmit = $inventoryRequest->status === InventoryRequest::REJECTED
            && $inventoryRequest->requested_by === $user->id
            && $user->can('create', InventoryRequest::class)
            && ! $inventoryRequest->resubmission;

        return Inertia::render('Requests/Show', [
            'request' => [
                ...$inventoryRequest->toPayload(),
                'reviewer' => $inventoryRequest->reviewer?->name,
                'created_at' => $inventoryRequest->created_at?->toIso8601String(),
                'reviewed_at' => $inventoryRequest->reviewed_at?->toIso8601String(),
                'resubmission' => $inventoryRequest->resubmission ? ['id' => $inventoryRequest->resubmission->id, 'request_code' => $inventoryRequest->resubmission->request_code] : null,
                'resubmitted_from' => $inventoryRequest->resubmittedFrom ? ['id' => $inventoryRequest->resubmittedFrom->id, 'request_code' => $inventoryRequest->resubmittedFrom->request_code] : null,
                'lines' => $inventoryRequest->items->filter(fn ($l) => ! $l->item?->archived_at)->map(fn ($l) => [
                    'inventory_item_id' => $l->inventory_item_id,
                    'quantity' => $l->quantity_requested,
                ])->values(),
            ],
            'branch' => $inventoryRequest->branchName(),
            'timeline' => $inventoryRequest->statusLogs->map(fn ($l) => [
                'id' => $l->id,
                'from' => $l->from_status,
                'to' => $l->to_status,
                'by' => $l->user?->name,
                'remarks' => $l->remarks,
                'at' => $l->created_at?->toIso8601String(),
            ])->values(),
            'canReview' => $user->can('review', $inventoryRequest),
            'canReceive' => $user->hasRole(User::ROLE_STAFF) && $inventoryRequest->status === InventoryRequest::APPROVED,
            'canResubmit' => $canResubmit,
            'resubmitAction' => $user->hasRole(User::ROLE_STAFF) ? '/encoding' : '/inventory-requests',
            'items' => $canResubmit ? InventoryItem::active()->orderBy('name')->get(['id', 'branch_id', 'name', 'unit']) : [],
        ]);
    }
}
