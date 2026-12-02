<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $pendingFunding = $this->relationLoaded('fundingRequests')
            ? (float) $this->fundingRequests->where('status', 'pending')->sum('amount')
            : null;

        return [
            'id' => $this->id,
            'available_balance' => (float) $this->available_balance,
            'locked_balance' => (float) $this->locked_balance,
            'savings_balance' => (float) $this->target_savings_balance
                + (float) $this->asset_savings_balance
                + (float) $this->safelock_balance,
            'target_savings_balance' => (float) $this->target_savings_balance,
            'safelock_balance' => (float) $this->safelock_balance,
            'asset_savings_balance' => (float) $this->asset_savings_balance,
            'total_balance' => $this->getTotalBalance(),
            'pending_funding_total' => $pendingFunding,
            'virtual_account' => $this->virtual_account_number ? [
                'number' => $this->virtual_account_number,
                'name' => $this->virtual_account_name,
                'bank' => $this->virtual_bank_name,
            ] : null,
            'safelock_locked_until' => $this->safelock_locked_until?->toIso8601String(),
            'target_savings_goal' => $this->getGoalProgress('target'),
            'asset_savings_goal' => $this->getGoalProgress('asset'),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
