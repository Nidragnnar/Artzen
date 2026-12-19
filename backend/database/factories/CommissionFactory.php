<?php

namespace Database\Factories;

use App\Enums\CommissionStatus;
use App\Models\Client;
use App\Models\Commission;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Commission>
 */
class CommissionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            // Cliente sempre do mesmo workspace da comissão
            'client_id' => fn (array $attributes) => Client::factory()->create(['workspace_id' => $attributes['workspace_id']])->id,
            'title' => fake()->sentence(3),
            'description' => null,
            'category' => 'Sprite',
            'price_amount' => fake()->numberBetween(1000, 50000),
            'currency' => 'BRL',
            'due_date' => null,
            'priority' => 'normal',
            'status' => CommissionStatus::Inquiry,
            'status_changed_at' => now(),
        ];
    }

    public function status(CommissionStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
