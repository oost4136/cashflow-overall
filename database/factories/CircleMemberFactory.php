<?php

namespace Database\Factories;

use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CircleMemberFactory extends Factory
{
    protected $model = CircleMember::class;

    public function definition(): array
    {
        return [
            'circle_id' => Circle::factory(),
            'user_id' => User::factory(),
            'slots_count' => 1,
            'payout_order' => 1,
            'status' => CircleMember::STATUS_ACTIVE,
            'joined_at' => now(),
        ];
    }
}
