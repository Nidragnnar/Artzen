<?php

namespace Database\Factories;

use App\Models\PortfolioProfile;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PortfolioProfile>
 */
class PortfolioProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'slug' => fake()->unique()->lexify('artista-????'),
            'display_name' => fake()->name(),
            'is_published' => true,
        ];
    }
}
