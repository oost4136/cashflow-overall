<?php

namespace Database\Factories;

use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'wallet_id' => Wallet::factory(),
            'type' => Transaction::TYPE_CREDIT,
            'amount' => 1000,
            'balance_before' => 0,
            'balance_after' => 1000,
            'reference' => Transaction::generateReference(),
            'description' => 'Test transaction',
        ];
    }
}
