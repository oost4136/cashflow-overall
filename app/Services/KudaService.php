<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\Setting;

class KudaService
{
    protected $baseUrl;
    protected $email;
    protected $apiKey;

    public function __construct()
    {
        $this->baseUrl = Setting::get('kuda_api_url') ?? config('services.kuda.url', 'https://kuda-openapi.kuda.com/v2.1');
        $this->email = Setting::get('kuda_email') ?? config('services.kuda.email');
        $this->apiKey = Setting::get('kuda_api_key') ?? config('services.kuda.api_key');
    }

    /**
     * Get the Bearer token using email and API Key.
     */
    public function getAccessToken()
    {
        $response = Http::post("{$this->baseUrl}/Account/GetToken", [
            'email' => $this->email,
            'apiKey' => $this->apiKey,
        ]);

        if ($response->successful()) {
            $json = $response->json();
            return is_array($json) && isset($json['data']) ? $json['data'] : $json;
        }

        Log::error('Kuda GetToken failed', ['response' => $response->body()]);
        return null;
    }

    /**
     * Call the Kuda OpenAPI wrapper
     */
    public function callApi($serviceType, $requestRef, $data = [])
    {
        $token = $this->getAccessToken();
        if (!$token) return false;

        $payload = [
            'serviceType' => $serviceType,
            'requestRef' => $requestRef,
            'data' => $data
        ];

        $response = Http::withToken((string) $token)
            ->post("{$this->baseUrl}", $payload);

        if ($response->successful()) {
            return $response->json();
        }

        Log::error("Kuda {$serviceType} failed", ['response' => $response->body()]);
        return false;
    }

    /**
     * Create a virtual account for a user.
     */
    public function createVirtualAccount($user)
    {
        $requestRef = (string) Str::uuid();

        $nameParts = explode(' ', $user->name, 2);
        $firstName = $nameParts[0];
        $lastName = $nameParts[1] ?? $nameParts[0];

        $data = [
            'email' => $user->email,
            'phoneNumber' => $user->phone ?? '08000000000',
            'lastName' => $lastName,
            'firstName' => $firstName,
            'trackingReference' => 'VA_' . $user->id . '_' . time(),
        ];

        try {
            $response = $this->callApi('ADMIN_CREATE_VIRTUAL_ACCOUNT', $requestRef, $data);

            if ($response && isset($response['data']['accountNumber'])) {
                return $response['data'];
            }
        } catch (\Exception $e) {
            Log::warning('Kuda API unavailable', ['error' => $e->getMessage()]);
        }

        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Unable to create a virtual account right now. Please try again later.');
        }

        return [
            'accountNumber' => '8' . rand(100000000, 999999999),
            'accountName' => 'CashFlow - ' . $user->name,
            'bankName' => 'Kuda Microfinance Bank',
            'trackingReference' => $data['trackingReference'],
        ];
    }
}
