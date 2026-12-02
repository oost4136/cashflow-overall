<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentAccountResource;
use App\Models\PaymentAccount;
use App\Models\Setting;

class MetaController extends Controller
{
    public function health()
    {
        return response()->json([
            'status' => 'ok',
            'time' => now()->toIso8601String(),
        ]);
    }

    public function config()
    {
        $supportWhatsapp = (string) Setting::get(
            'support_whatsapp_number',
            env('SUPPORT_WHATSAPP_NUMBER', '2348000000000')
        );
        $supportDigits = preg_replace('/[^0-9]/', '', $supportWhatsapp) ?: '2348000000000';

        return response()->json([
            'app' => [
                'name' => config('app.name'),
                'support_email' => Setting::get('support_email', config('mail.from.address')),
                'support_whatsapp' => $supportWhatsapp,
                'support_whatsapp_url' => 'https://wa.me/'.$supportDigits,
            ],
            'currency' => [
                'code' => 'NGN',
                'symbol' => '₦',
            ],
            'limits' => [
                'min_funding' => 1,
                'min_withdrawal' => 100,
                'max_withdrawal_fee_percent' => 100,
                'withdrawal_fee_percent' => (float) Setting::get('withdrawal_fee_percent', 0),
            ],
            'circles' => [
                'min_slots' => 1,
                'max_slots_per_join' => 10,
                'frequency_options' => [
                    ['value' => 'daily', 'label' => 'Daily'],
                    ['value' => 'weekly', 'label' => 'Weekly'],
                    ['value' => 'biweekly', 'label' => 'Biweekly'],
                    ['value' => 'monthly', 'label' => 'Monthly'],
                    ['value' => 'custom', 'label' => 'Custom'],
                ],
            ],
            'payment_accounts' => PaymentAccountResource::collection(
                PaymentAccount::active()->orderBy('bank_name')->get()
            ),
        ]);
    }
}
