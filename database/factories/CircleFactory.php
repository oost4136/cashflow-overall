<?php

namespace Database\Factories;

use App\Models\Circle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CircleFactory extends Factory
{
    protected $model = Circle::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => Circle::FREQUENCY_MONTHLY,
            'status' => Circle::STATUS_PENDING,
            'current_cycle' => 0,
            'penalty_rate' => 0.10,
            'commission_rate' => 0,
            'created_by' => User::factory(),
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Circle::STATUS_ACTIVE,
            'current_cycle' => 1,
            'next_cycle_due_at' => now()->addMonth(),
        ]);
    }

    public function daily(): static
    {
        return $this->state(fn (array $attributes) => [
            'cycle_frequency' => Circle::FREQUENCY_DAILY,
        ]);
    }

    public function weekly(): static
    {
        return $this->state(fn (array $attributes) => [
            'cycle_frequency' => Circle::FREQUENCY_WEEKLY,
        ]);
    }

    public function biweekly(): static
    {
        return $this->state(fn (array $attributes) => [
            'cycle_frequency' => Circle::FREQUENCY_BIWEEKLY,
        ]);
    }

    public function custom(int $days = 3): static
    {
        return $this->state(fn (array $attributes) => [
            'cycle_frequency' => Circle::FREQUENCY_CUSTOM,
            'custom_cycle_days' => $days,
        ]);
    }
}
