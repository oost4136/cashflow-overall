<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    private const TYPES = ['payment_reminder', 'payment_overdue', 'payout_ready', 'penalty_applied'];

    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->paginate(20);

        return NotificationResource::collection($notifications);
    }

    public function unread(Request $request)
    {
        $alertTypes = ['payment_reminder', 'payment_overdue', 'penalty_applied'];

        $unread = $request->user()->unreadNotifications()->get();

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

    public function markAsRead(Request $request, string $notification)
    {
        $record = $request->user()->notifications()->find($notification);

        if (! $record) {
            return response()->json(['message' => 'Notification not found.'], 404);
        }

        $record->markAsRead();

        return response()->json(['message' => 'Notification marked as read.']);
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['message' => 'All notifications marked as read.']);
    }

    public function updatePreferences(Request $request)
    {
        $request->validate([
            'payment_reminder' => ['sometimes', 'boolean'],
            'payment_overdue' => ['sometimes', 'boolean'],
            'payout_ready' => ['sometimes', 'boolean'],
            'penalty_applied' => ['sometimes', 'boolean'],
            'preferences' => ['sometimes', 'array'],
            'preferences.*' => ['boolean'],
        ]);

        $user = $request->user();
        $input = array_merge(
            (array) $request->input('preferences', []),
            $request->only(self::TYPES)
        );

        $preferences = [];

        foreach (self::TYPES as $type) {
            $preferences[$type] = array_key_exists($type, $input)
                ? (bool) $input[$type]
                : (bool) data_get($user->notification_preferences, $type, true);
        }

        $user->update(['notification_preferences' => $preferences]);

        return response()->json([
            'message' => 'Notification preferences saved.',
            'preferences' => $preferences,
        ]);
    }
}
