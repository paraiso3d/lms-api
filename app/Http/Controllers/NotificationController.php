<?php

namespace App\Http\Controllers;

use App\Models\ClassNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    // ============================================================
    // LIST MY CLASS NOTIFICATIONS (newest first)
    // Optional filters: class_id, unread=1, limit (default 50, max 100)
    // ============================================================
    public function getNotifications(Request $request)
    {
        $request->validate([
            'class_id' => 'nullable|integer',
            'limit'    => 'nullable|integer|min:1|max:100',
        ]);

        $query = $this->mine($request);
        $unreadCount = (clone $query)->whereNull('read_at')->count();

        if ($request->boolean('unread')) {
            $query->whereNull('read_at');
        }

        $notifications = $query
            ->with([
                'class:id,class_name',
                'actor:id,first_name,last_name,avatar',
            ])
            ->orderBy('id', 'desc')
            ->limit($request->limit ?? 50)
            ->get();

        return response()->json([
            'success'      => true,
            'unread_count' => $unreadCount,
            'data'         => $notifications,
        ]);
    }

    // ============================================================
    // MARK ONE AS READ
    // ============================================================
    public function markAsRead($id)
    {
        $notification = ClassNotification::where('id', $id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        if (!$notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read.',
            'data'    => $notification,
        ]);
    }

    // ============================================================
    // MARK ALL AS READ (optionally for one class)
    // ============================================================
    public function markAllAsRead(Request $request)
    {
        $request->validate([
            'class_id' => 'nullable|integer',
        ]);

        $this->mine($request)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Notifications marked as read.',
        ]);
    }

    private function mine(Request $request)
    {
        return ClassNotification::where('user_id', auth()->id())
            ->when($request->class_id, fn($q, $classId) => $q->where('class_id', $classId));
    }
}
