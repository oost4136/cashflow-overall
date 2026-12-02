<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class PushNotificationService
{
    private ?WebPush $webPush = null;

    public function __construct(private FcmService $fcm)
    {
    }

    public function sendToUser(User $user, string $title, string $body, string $url = '/dashboard'): void
    {
        $this->sendToSubscriptions(
            PushSubscription::where('user_id', $user->id)->get(),
            $title,
            $body,
            $url
        );
    }

    public function sendToAll(string $title, string $body, string $url = '/dashboard'): int
    {
        return $this->sendToSubscriptions(PushSubscription::all(), $title, $body, $url);
    }

    public function sendToUsers(iterable $users, string $title, string $body, string $url = '/dashboard'): int
    {
        $sent = 0;

        foreach ($users as $user) {
            $sent += $this->sendToSubscriptions(
                PushSubscription::where('user_id', $user->id)->get(),
                $title,
                $body,
                $url
            );
        }

        return $sent;
    }

    private function sendToSubscriptions(iterable $subscriptions, string $title, string $body, string $url): int
    {
        $sent = 0;

        foreach ($subscriptions as $subscription) {
            if ($this->sendToSubscription($subscription, $title, $body, $url)) {
                $sent++;
            }
        }

        return $sent;
    }

    private function sendToSubscription(PushSubscription $subscription, string $title, string $body, string $url): bool
    {
        try {
            if ($this->isDeviceSubscription($subscription)) {
                $result = $this->fcm->send(
                    (string) ($subscription->token ?: $subscription->endpoint),
                    $title,
                    $body,
                    ['url' => $url]
                );

                if ($result === FcmService::RESULT_INVALID_TOKEN) {
                    $subscription->delete();
                }

                return $result === FcmService::RESULT_SENT;
            }

            return $this->sendWebPush($subscription, $title, $body, $url);
        } catch (\Throwable $error) {
            Log::warning('Push notification failed', [
                'platform' => $subscription->platform,
                'error' => $error->getMessage(),
            ]);

            return false;
        }
    }

    private function isDeviceSubscription(PushSubscription $subscription): bool
    {
        return $subscription->token !== null
            || in_array($subscription->platform, ['android', 'ios'], true);
    }

    private function sendWebPush(PushSubscription $subscription, string $title, string $body, string $url): bool
    {
        $webPush = $this->webPush();

        if ($webPush === null) {
            return false;
        }

        $webSubscription = Subscription::create([
            'endpoint' => $subscription->endpoint,
            'keys' => [
                'p256dh' => $subscription->p256dh,
                'auth' => $subscription->auth,
            ],
        ]);

        $report = $webPush->sendOneNotification(
            $webSubscription,
            (string) json_encode([
                'title' => $title,
                'body' => $body,
                'icon' => '/icons/icon-192.png',
                'badge' => '/icons/icon-192.png',
                'url' => $url,
            ])
        );

        if ($report->isSuccess()) {
            return true;
        }

        if ($report->isSubscriptionExpired()) {
            $subscription->delete();
        }

        return false;
    }

    private function webPush(): ?WebPush
    {
        if ($this->webPush !== null) {
            return $this->webPush;
        }

        $publicKey = config('services.vapid.public_key');
        $privateKey = config('services.vapid.private_key');

        if (! is_string($publicKey) || $publicKey === ''
            || ! is_string($privateKey) || $privateKey === '') {
            return null;
        }

        $this->webPush = new WebPush([
            'VAPID' => [
                'subject' => config('services.vapid.email'),
                'publicKey' => $publicKey,
                'privateKey' => $privateKey,
            ],
        ]);

        return $this->webPush;
    }
}
