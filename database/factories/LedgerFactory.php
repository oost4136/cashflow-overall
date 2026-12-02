<?php

namespace Database\Factories;

use App\Models\Ledger;
use App\Models\Circle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LedgerFactory extends Factory
{
    protected $model = Ledger::class;

    public function definition(): array
    {
        return [
            'circle_id' => Circle::factory(),
            'user_id' => User::factory(),
            'type' => Ledger::TYPE_CONTRIBUTION,
            'amount' => 5000,
            'cycle_number' => 1,
            'reference' => Ledger::generateReference(),
            'description' => 'Test entry',
        ];
    }
}
