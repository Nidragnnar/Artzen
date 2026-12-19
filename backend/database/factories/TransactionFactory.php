<?php

namespace Database\Factories;

use App\Models\Transaction;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'type' => 'income',
            'status' => 'paid',
            'description' => fake()->sentence(3),
            'amount' => fake()->numberBetween(1000, 50000),
            'currency' => 'BRL',
            'occurred_on' => now()->toDateString(),
        ];
    }

    public function expense(): static
    {
        return $this->state(['type' => 'expense']);
    }
}
