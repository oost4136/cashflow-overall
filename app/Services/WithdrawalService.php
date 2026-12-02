<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WithdrawalRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WithdrawalService
{
    public function createRequest(User $user, float $amount, int $bankAccountId): WithdrawalRequest
    {
        $wallet = $user->wallet;

        if (! $wallet) {
            throw ValidationException::withMessages([
                'amount' => 'No wallet found. Please contact support.',
            ]);
        }

        if ($wallet->withdrawalRequests()->where('status', WithdrawalRequest::STATUS_PENDING)->exists()) {
            throw ValidationException::withMessages([
                'amount' => 'You already have a pending withdrawal request. Please wait for it to be reviewed.',
            ]);
        }

        $bankAccount = $user->bankAccounts()->whereKey($bankAccountId)->first();

        if (! $bankAccount) {
            throw ValidationException::withMessages([
                'bank_account_id' => 'Invalid bank account selected.',
            ]);
        }

        $amount = round($amount, 2);

        if ((float) $wallet->available_balance < $amount) {
            throw ValidationException::withMessages([
                'amount' => 'Insufficient available balance.',
            ]);
        }

        $feePercent = (float) Setting::get('withdrawal_fee_percent', 0);
        $feeAmount = round($amount * $feePercent / 100, 2);
        $netAmount = round($amount - $feeAmount, 2);

        return DB::transaction(function () use ($user, $wallet, $amount, $feePercent, $feeAmount, $netAmount, $bankAccount) {
            $wallet = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();

            if ((float) $wallet->available_balance < $amount) {
                throw ValidationException::withMessages([
                    'amount' => 'Insufficient available balance.',
                ]);
            }

            $balanceBefore = (float) $wallet->available_balance;
            $wallet->debit($amount);

            Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => Transaction::TYPE_DEBIT,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceBefore - $amount,
                'reference' => 'WR-'.strtoupper(bin2hex(random_bytes(5))),
                'description' => 'Withdrawal request to '.$bankAccount->bank_name.' '.$bankAccount->getMaskedNumber(),
            ]);

            return WithdrawalRequest::create([
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'amount' => $amount,
                'fee_percent' => $feePercent,
                'fee_amount' => $feeAmount,
                'net_amount' => $netAmount,
                'bank_account_id' => $bankAccount->id,
                'bank_name' => $bankAccount->bank_name,
                'account_number' => $bankAccount->account_number,
                'account_name' => $bankAccount->account_name,
                'status' => WithdrawalRequest::STATUS_PENDING,
            ]);
        });
    }
}
