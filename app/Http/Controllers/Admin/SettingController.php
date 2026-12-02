<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class SettingController extends Controller
{
    private const KUDA_KEYS = [
        'kuda_api_url' => 'KUDA_API_URL',
        'kuda_email' => 'KUDA_EMAIL',
        'kuda_api_key' => 'KUDA_API_KEY',
        'kuda_webhook_username' => 'KUDA_WEBHOOK_USERNAME',
        'kuda_webhook_password' => 'KUDA_WEBHOOK_PASSWORD',
        'kuda_webhook_secret' => 'KUDA_WEBHOOK_SECRET',
    ];

    public function index()
    {
        $settings = Setting::getMany(array_keys(self::KUDA_KEYS));

        $settings['kuda_api_url'] = $settings['kuda_api_url'] ?? 'https://kuda-openapi.kuda.com/v2.1';
        $settings['withdrawal_fee_percent'] = Setting::get('withdrawal_fee_percent', 0);
        $settings['support_whatsapp_number'] = Setting::get('support_whatsapp_number', env('SUPPORT_WHATSAPP_NUMBER', '2348000000000'));

        return view('admin.settings', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'kuda_api_url' => 'required|url',
            'kuda_email' => 'required|email',
            'kuda_api_key' => 'required|string|min:10',
            'kuda_webhook_username' => 'required|string|min:3',
            'kuda_webhook_password' => 'required|string|min:3',
            'kuda_webhook_secret' => 'required|string|min:10',
            'withdrawal_fee_percent' => 'nullable|numeric|min:0|max:100',
            'support_whatsapp_number' => 'nullable|string|max:30',
        ]);

        if (! isset($validated['withdrawal_fee_percent'])) {
            unset($validated['withdrawal_fee_percent']);
        }

        Setting::setMany($validated);

        Activity::log('settings_updated', 'Updated system settings');

        return redirect()->route('admin.settings')
            ->with('success', 'Settings saved successfully!');
    }

    public function test()
    {
        $email = Setting::get('kuda_email') ?? config('services.kuda.email');
        $apiKey = Setting::get('kuda_api_key') ?? config('services.kuda.api_key');
        $baseUrl = Setting::get('kuda_api_url') ?? config('services.kuda.url');

        if (!$email || !$apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'API Email and Key are not configured.',
            ]);
        }

        try {
            $response = Http::timeout(10)->post("{$baseUrl}/Account/GetToken", [
                'email' => $email,
                'apiKey' => $apiKey,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['data'])) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Connection successful! Token received.',
                    ]);
                }
            }

            return response()->json([
                'success' => false,
                'message' => 'Kuda API error: ' . $response->body(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Connection failed: ' . $e->getMessage(),
            ]);
        }
    }

    public function sendTestEmail(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
        ]);

        try {
            Mail::raw(
                "This is a test email from CashFlow Circle.\n\nIf you received this, your email delivery is working correctly.",
                function ($message) use ($validated) {
                    $message->to($validated['email'])
                        ->subject('CashFlow Circle — Test Email');
                }
            );

            Activity::log('test_email_sent', "Sent test email to {$validated['email']}");

            return response()->json([
                'success' => true,
                'message' => "Test email sent to {$validated['email']}. Check the inbox (and spam folder).",
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Send failed: ' . $e->getMessage(),
            ]);
        }
    }
}
