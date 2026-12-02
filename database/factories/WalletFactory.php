<?php

namespace Database\Factories;

use App\Models\Wallet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class WalletFactory extends Factory
{
    protected $model = Wallet::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'available_balance' => 0,
            'locked_balance' => 0,
            'target_savings_balance' => 0,
            'safelock_balance' => 0,
            'asset_savings_balance' => 0,
        ];
    }

    public function funded(float $amount = 50000): static
    {
        return $this->state(fn (array $attributes) => [
            'available_balance' => $amount,
        ]);
    }
}
