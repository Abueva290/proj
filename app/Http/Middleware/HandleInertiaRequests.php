<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Models\InventoryRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'username' => $request->user()->username,
                    'role' => $request->user()->role,
                    'role_label' => $request->user()->role_label,
                    'email' => $request->user()->email,
                ] : null,
            ],
            'notifications' => fn () => $request->user() ? [
                'unread' => $request->user()->userNotifications()->unread()->count(),
                'recent' => $request->user()->userNotifications()->with('request:id,request_code')->limit(6)->get()->map(fn ($n) => $n->toPayload())->values(),
                'pending_approvals' => $request->user()->hasRole(User::ROLE_CONTROLLER) ? InventoryRequest::pending()->count() : null,
            ] : null,
            'branches' => fn () => $request->user() ? Branch::orderBy('name')->get(['id', 'name']) : [],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
            ],
        ];
    }
}
