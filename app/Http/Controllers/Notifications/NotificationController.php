<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $notifications = $request->user()->userNotifications()
            ->with('request:id,request_code')
            ->when($filter === 'unread', fn ($q) => $q->unread())
            ->paginate(15)->withQueryString()
            ->through(fn ($n) => $n->toPayload());

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
            'filter' => $filter,
        ]);
    }

    public function open(Request $request, UserNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 404);

        $notification->update(['read_at' => $notification->read_at ?? now()]);

        return $notification->inventory_request_id
            ? redirect()->route('requests.show', $notification->inventory_request_id)
            : redirect()->route('notifications.index');
    }

    public function markRead(Request $request, UserNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 404);

        $notification->update(['read_at' => $notification->read_at ?? now()]);

        return back();
    }

    public function markAllRead(Request $request)
    {
        $request->user()->userNotifications()->unread()->update(['read_at' => now()]);

        return back();
    }
}
