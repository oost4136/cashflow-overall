<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    public const RESULT_SENT = 'sent';
    public const RESULT_INVALID_TOKEN = 'invalid_token';
    public const RESULT_FAILED = 'failed';
    public const RESULT_NOT_CONFIGURED = 'not_configured';

    public function send(string $deviceToken, string $title, string $body, array $data = []): string
    {
        if ($deviceToken === '') {
            return self::RESULT_INVALID_TOKEN;
        }

        $credentials = $this->credentials();

        if ($credentials === null) {
            return self::RESULT_NOT_CONFIGURED;
        }

        $accessToken = $this->accessToken($credentials);

        if ($accessToken === null) {
            return self::RESULT_FAILED;
        }

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(15)
            ->post(
                "https://fcm.googleapis.com/v1/projects/{$credentials['project_id']}/messages:send",
                [
                    'message' => [
                        'token' => $deviceToken,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'data' => $this->stringData($data),
                        'android' => [
                            'priority' => 'high',
                            'notification' => [
                                'channel_id' => 'cashflow_alerts_v2',
                                'sound' => 'default',
                            ],
                        ],
                    ],
                ]
            );

        if ($response->successful()) {
            return self::RESULT_SENT;
        }

        $errorStatus = (string) $response->json('error.status', '');
        $errorMessage = (string) $response->json('error.message', '');

        if ($response->status() === 404
            || $errorStatus === 'NOT_FOUND'
            || str_contains(strtoupper($errorMessage), 'REGISTRATION TOKEN')) {
            return self::RESULT_INVALID_TOKEN;
        }

        Log::warning('FCM send failed', [
            'status' => $response->status(),
            'error_status' => $errorStatus,
        ]);

        return self::RESULT_FAILED;
    }

    private function stringData(array $data): array
    {
        $normalized = [];

        foreach ($data as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $normalized[(string) $key] = (string) $value;
            } else {
                $normalized[(string) $key] = (string) json_encode($value);
            }
        }

        return $normalized;
    }

    private function accessToken(array $credentials): ?string
    {
        $cacheKey = 'fcm_access_token_'.sha1($credentials['project_id'].'|'.$credentials['client_email']);
        $cached = Cache::get($cacheKey);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $now = time();
        $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode((string) json_encode([
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));
        $signingInput = $header.'.'.$claims;
        $signature = '';

        if (! openssl_sign($signingInput, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
            Log::warning('FCM service account private key could not sign a token');

            return null;
        }

        $response = Http::asForm()
            ->timeout(15)
            ->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $signingInput.'.'.$this->base64UrlEncode($signature),
            ]);

        if (! $response->successful()) {
            Log::warning('FCM access token request failed', ['status' => $response->status()]);

            return null;
        }

        $token = $response->json('access_token');

        if (! is_string($token) || $token === '') {
            Log::warning('FCM access token response did not include a token');

            return null;
        }

        Cache::put($cacheKey, $token, now()->addMinutes(50));

        return $token;
    }

    private function credentials(): ?array
    {
        $path = config('services.fcm.credentials_path');

        if (is_string($path) && $path !== '' && is_readable($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);

            if (is_array($decoded)) {
                return $this->normalizeCredentials(
                    $decoded['project_id'] ?? null,
                    $decoded['client_email'] ?? null,
                    $decoded['private_key'] ?? null
                );
            }
        }

        return $this->normalizeCredentials(
            config('services.fcm.project_id'),
            config('services.fcm.client_email'),
            config('services.fcm.private_key')
        );
    }

    private function normalizeCredentials(mixed $projectId, mixed $clientEmail, mixed $privateKey): ?array
    {
        if (! is_string($projectId) || $projectId === ''
            || ! is_string($clientEmail) || $clientEmail === ''
            || ! is_string($privateKey) || $privateKey === '') {
            return null;
        }

        $privateKey = str_replace('\n', "\n", $privateKey);

        return [
            'project_id' => $projectId,
            'client_email' => $clientEmail,
            'private_key' => $privateKey,
        ];
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
