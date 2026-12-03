<?php

namespace App\Http\Controllers;

use App\Models\SystemNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Centro de Notificaciones del Usuario
     */
    public function index()
    {
        $user = auth()->user();
        $notifications = $user->systemNotifications()->latest()->paginate(25);
        $unreadCount = $user->systemNotifications()->unread()->count();

        return view('notifications.index', compact('notifications', 'unreadCount'));
    }

    /**
     * Marcar una notificación específica como leída
     */
    public function markAsRead(Request $request, SystemNotification $notification)
    {
        if ($notification->user_id !== auth()->id()) {
            abort(403);
        }

        $notification->markAsRead();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        if ($notification->action_url) {
            return redirect($notification->action_url);
        }

        return back()->with('status', 'Notificación marcada como leída.');
    }

    /**
     * Marcar todas las notificaciones del usuario como leídas
     */
    public function markAllAsRead(Request $request)
    {
        auth()->user()->systemNotifications()->unread()->update(['read_at' => now()]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('status', 'Todas las notificaciones han sido marcadas como leídas.');
    }

    /**
     * Endpoint API para el dropdown en tiempo real
     */
    public function unreadCount()
    {
        $user = auth()->user();
        if (! $user) {
            return response()->json(['unread_count' => 0, 'notifications' => []]);
        }

        $unreadCount = $user->systemNotifications()->unread()->count();
        $recent = $user->systemNotifications()->latest()->take(6)->get()->map(function ($n) {
            return [
                'id' => $n->id,
                'title' => $n->title,
                'message' => $n->message,
                'icon' => $n->lucide_icon,
                'type' => $n->type,
                'is_read' => $n->isRead(),
                'action_url' => $n->action_url ?? route('notifications.index'),
                'time_ago' => $n->created_at->diffForHumans(),
            ];
        });

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $recent,
        ]);
    }
}
