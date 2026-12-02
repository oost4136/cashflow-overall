<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

class SavingsService
{
    public const OK = 'ok';
    public const NO_WALLET = 'no_wallet';
    public const INSUFFICIENT_AVAILABLE = 'insufficient_available';
    public const INSUFFICIENT_BUCKET = 'insufficient_bucket';
    public const STILL_LOCKED = 'still_locked';

    public const TARGET = 'target';
    public const SAFELOCK = 'safelock';
    public const ASSET = 'asset';

    public function deposit(User $user, string $bucket, float $amount, ?int $lockDays = null): array
    {
        return DB::transaction(function () use ($user, $bucket, $amount, $lockDays) {
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();

            if (! $wallet) {
                return $this->result(self::NO_WALLET);
            }

            if (! $wallet->hasEnoughFunds($amount)) {
                return $this->result(self::INSUFFICIENT_AVAILABLE);
            }

            $balanceBefore = (float) $wallet->available_balance;

            switch ($bucket) {
                case 'target':
                    $wallet->targetSavingsDeposit($amount);
                    $description = 'Transfer to Target Savings';
                    break;
                case 'safelock':
                    $wallet->safelockDeposit($amount, $lockDays ?? 30);
                    $wallet->save();
                    $description = 'Transfer to SafeLock (locked for '.($lockDays ?? 30).' days)';
                    break;
                case 'asset':
                    $wallet->assetSavingsDeposit($amount);
                    $description = 'Transfer to Asset Savings';
                    break;
                default:
                    throw new \InvalidArgumentException("Unknown savings bucket: {$bucket}");
            }

            Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => Transaction::TYPE_DEBIT,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceBefore - $amount,
                'reference' => Transaction::generateReference(),
                'description' => $description,
            ]);

            return $this->result(self::OK, $wallet->refresh());
        });
    }

    public function withdraw(User $user, string $bucket, float $amount): array
    {
        return DB::transaction(function () use ($user, $bucket, $amount) {
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();

            if (! $wallet) {
                return $this->result(self::NO_WALLET);
            }

            $balanceColumn = [
                'target' => 'target_savings_balance',
                'safelock' => 'safelock_balance',
                'asset' => 'asset_savings_balance',
            ][$bucket] ?? null;

            if ($balanceColumn === null) {
                throw new \InvalidArgumentException("Unknown savings bucket: {$bucket}");
            }

            if ((float) $wallet->{$balanceColumn} < $amount) {
                return $this->result(self::INSUFFICIENT_BUCKET);
            }

            if ($bucket === 'safelock' && $wallet->safelock_locked_until && now()->lessThan($wallet->safelock_locked_until)) {
                return $this->result(self::STILL_LOCKED, null, $wallet->safelock_locked_until->format('M d, Y'));
            }

            $balanceBefore = (float) $wallet->available_balance;

            switch ($bucket) {
                case 'target':
                    $wallet->targetSavingsWithdraw($amount);
                    $description = 'Withdrawal from Target Savings';
                    break;
                case 'safelock':
                    $wallet->safelockWithdraw($amount);
                    $description = 'Withdrawal from SafeLock';
                    break;
                case 'asset':
                    $wallet->assetSavingsWithdraw($amount);
                    $description = 'Withdrawal from Asset Savings';
                    break;
            }

            Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => Transaction::TYPE_CREDIT,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceBefore + $amount,
                'reference' => Transaction::generateReference(),
                'description' => $description,
            ]);

            return $this->result(self::OK, $wallet->refresh());
        });
    }

    private function result(string $status, ?Wallet $wallet = null, ?string $detail = null): array
    {
        return [
            'status' => $status,
            'wallet' => $wallet,
            'detail' => $detail,
        ];
    }
}
