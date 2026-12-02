<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead(Request $request, $id)
    {
        $notification = $request->user()->notifications()->find($id);

        if ($notification) {
            $notification->markAsRead();
        }

        return back();
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }

    public function updatePreferences(Request $request)
    {
        $user = $request->user();

        $types = ['payment_reminder', 'payment_overdue', 'payout_ready', 'penalty_applied'];

        $preferences = [];
        foreach ($types as $type) {
            $preferences[$type] = $request->boolean($type);
        }

        $user->update(['notification_preferences' => $preferences]);

        return back()->with('success', 'Notification preferences saved.');
    }

    public function unreadStatus(Request $request)
    {
        $alertTypes = ['payment_reminder', 'payment_overdue', 'penalty_applied'];

        $unread = $request->user()->unreadNotifications;

        $alert = $unread->first(function ($notification) use ($alertTypes) {
            return in_array($notification->data['type'] ?? null, $alertTypes, true);
        });

        return response()->json([
            'count' => $unread->count(),
            'alert' => $alert ? [
                'id' => $alert->id,
                'message' => $alert->data['message'] ?? null,
            ] : null,
        ]);
    }
}
