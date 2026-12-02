<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function kudaWebhook(Request $request)
    {
        Log::info('Kuda Webhook Received', ['reference' => $request->input('reference')]);

        if (! $this->validateWebhookSignature($request)) {
            Log::warning('Kuda Webhook: Invalid signature');

            return response()->json(['status' => 'failed', 'message' => 'Unauthorized'], 401);
        }

        if (! $this->validateWebhookCredentials($request)) {
            return response()->json(['status' => 'failed', 'message' => 'Unauthorized'], 401);
        }

        $data = $request->all();

        $accountNumber = $data['accountNumber'] ?? null;
        $amount = $data['amount'] ?? 0;
        $reference = $data['reference'] ?? 'KUDA_'.time();

        if (! $accountNumber || $amount <= 0) {
            return response()->json(['status' => 'failed', 'message' => 'Invalid data'], 400);
        }

        $wallet = Wallet::where('virtual_account_number', $accountNumber)->first();

        if (! $wallet) {
            Log::warning('Kuda Webhook: Wallet not found for virtual account '.$accountNumber);

            return response()->json(['status' => 'failed', 'message' => 'Account not found'], 404);
        }

        $credited = DB::transaction(function () use ($wallet, $amount, $reference) {
            $locked = Wallet::whereKey($wallet->id)->lockForUpdate()->first();

            if (Transaction::where('reference', $reference)->exists()) {
                return null;
            }

            $balanceBefore = (float) $locked->available_balance;
            $locked->credit($amount);

            Transaction::create([
                'wallet_id' => $locked->id,
                'type' => 'credit',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => (float) $locked->fresh()->available_balance,
                'description' => 'Virtual Account Deposit (Kuda)',
                'reference' => $reference,
            ]);

            return true;
        });

        if ($credited === null) {
            return response()->json(['status' => 'success', 'message' => 'Already processed']);
        }

        return response()->json(['status' => 'success']);
    }

    protected function validateWebhookSignature(Request $request): bool
    {
        $secret = Setting::get('kuda_webhook_secret') ?: config('services.kuda.webhook_secret');

        if (empty($secret)) {
            Log::error('Kuda Webhook: webhook secret is not configured - rejecting request');

            return false;
        }

        $signature = $request->header('x-kuda-signature');

        if (empty($signature)) {
            return false;
        }

        $expectedSignature = hash_hmac('sha512', $request->getContent(), $secret);

        return hash_equals($expectedSignature, $signature);
    }

    protected function validateWebhookCredentials(Request $request): bool
    {
        $expectedUsername = Setting::get('kuda_webhook_username') ?: config('services.kuda.webhook_username');
        $expectedPassword = Setting::get('kuda_webhook_password') ?: config('services.kuda.webhook_password');

        if (empty($expectedUsername) || empty($expectedPassword)) {
            Log::error('Kuda Webhook: webhook credentials are not configured - rejecting request');

            return false;
        }

        $username = $request->header('username');
        $encodedPassword = $request->header('password');
        $password = base64_decode($encodedPassword);

        return $username === $expectedUsername && $password === $expectedPassword;
    }
}
