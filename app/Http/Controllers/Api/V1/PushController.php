<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushController extends Controller
{
    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => 'nullable|required_without:token|url',
            'token' => 'nullable|required_without:endpoint|string',
            'platform' => 'nullable|string|in:web,android,ios',
            'p256dh' => 'nullable|required_with:endpoint|string',
            'auth' => 'nullable|required_with:endpoint|string',
        ]);

        $isDevice = ! empty($validated['token']);
        $key = $isDevice ? $validated['token'] : $validated['endpoint'];

        PushSubscription::updateOrCreate(
            ['endpoint' => $key],
            [
                'user_id' => $request->user()->id,
                'token' => $isDevice ? $validated['token'] : null,
                'platform' => $validated['platform'] ?? ($isDevice ? 'android' : 'web'),
                'p256dh' => $isDevice ? '' : $validated['p256dh'],
                'auth' => $isDevice ? '' : $validated['auth'],
            ]
        );

        return response()->json(['success' => true]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => 'nullable|required_without:token|url',
            'token' => 'nullable|required_without:endpoint|string',
        ]);

        $key = ! empty($validated['token']) ? $validated['token'] : $validated['endpoint'];

        PushSubscription::where('endpoint', $key)
            ->where('user_id', $request->user()->id)
            ->delete();

        return response()->json(['success' => true]);
    }
}
