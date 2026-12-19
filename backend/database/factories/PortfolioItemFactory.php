<?php

namespace Database\Factories;

use App\Models\PortfolioItem;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PortfolioItem>
 */
class PortfolioItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'title' => fake()->words(2, true),
            'is_public' => true,
            'is_featured' => false,
        ];
    }
}
