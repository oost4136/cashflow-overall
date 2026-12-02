<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'available_balance',
        'locked_balance',
        'target_savings_balance',
        'safelock_balance',
        'asset_savings_balance',
        'virtual_account_number',
        'virtual_account_name',
        'virtual_bank_name',
        'kuda_tracking_reference',
        'safelock_locked_until',
        'target_savings_goal_name',
        'target_savings_goal',
        'asset_savings_goal_name',
        'asset_savings_goal',
    ];

    protected $casts = [
        'available_balance' => 'decimal:2',
        'locked_balance' => 'decimal:2',
        'target_savings_balance' => 'decimal:2',
        'safelock_balance' => 'decimal:2',
        'asset_savings_balance' => 'decimal:2',
        'safelock_locked_until' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function fundingRequests()
    {
        return $this->hasMany(FundingRequest::class);
    }

    public function withdrawalRequests()
    {
        return $this->hasMany(WithdrawalRequest::class);
    }

    public function getTotalBalance(): float
    {
        return (float) $this->available_balance
             + (float) $this->locked_balance
             + (float) $this->target_savings_balance
             + (float) $this->safelock_balance
             + (float) $this->asset_savings_balance;
    }

    public function hasEnoughFunds(float $amount): bool
    {
        return (float) $this->available_balance >= $amount;
    }

    public function credit(float $amount): void
    {
        $this->increment('available_balance', $amount);
    }

    public function debit(float $amount): void
    {
        $this->decrement('available_balance', $amount);
    }

    public function lock(float $amount): void
    {
        $this->decrement('available_balance', $amount);
        $this->increment('locked_balance', $amount);
    }

    public function releaseLocked(float $amount): void
    {
        $this->decrement('locked_balance', $amount);
        $this->increment('available_balance', $amount);
    }

    public function consumeLocked(float $amount): void
    {
        $amount = max(0, min($amount, (float) $this->locked_balance));

        if ($amount > 0) {
            $this->decrement('locked_balance', $amount);
        }
    }

    public function targetSavingsDeposit(float $amount): void
    {
        $this->decrement('available_balance', $amount);
        $this->increment('target_savings_balance', $amount);
    }

    public function targetSavingsWithdraw(float $amount): void
    {
        $this->decrement('target_savings_balance', $amount);
        $this->increment('available_balance', $amount);
    }

    public function safelockDeposit(float $amount, int $lockDays = 30): void
    {
        $this->decrement('available_balance', $amount);
        $this->increment('safelock_balance', $amount);
        $this->safelock_locked_until = now()->addDays($lockDays);
    }

    public function safelockWithdraw(float $amount): void
    {
        $this->decrement('safelock_balance', $amount);
        $this->increment('available_balance', $amount);
    }

    public function assetSavingsDeposit(float $amount): void
    {
        $this->decrement('available_balance', $amount);
        $this->increment('asset_savings_balance', $amount);
    }

    public function assetSavingsWithdraw(float $amount): void
    {
        $this->decrement('asset_savings_balance', $amount);
        $this->increment('available_balance', $amount);
    }

    public function getGoalProgress(string $type): ?array
    {
        $column = $type === 'target' ? 'target_savings_goal' : 'asset_savings_goal';
        $balanceColumn = $type === 'target' ? 'target_savings_balance' : 'asset_savings_balance';
        $nameColumn = $type === 'target' ? 'target_savings_goal_name' : 'asset_savings_goal_name';

        $goal = (float) ($this->{$column} ?? 0);
        if ($goal <= 0) {
            return null;
        }

        $saved = (float) $this->{$balanceColumn};

        return [
            'name' => $this->{$nameColumn} ?? ($type === 'target' ? 'Target Savings' : 'Asset Savings'),
            'goal' => $goal,
            'saved' => $saved,
            'remaining' => max(0, $goal - $saved),
            'percent' => min(100, $goal > 0 ? round(($saved / $goal) * 100, 1) : 0),
            'complete' => $saved >= $goal,
        ];
    }
}
