<?php

namespace Database\Factories;

use App\Enums\ContactPlatform;
use App\Models\Client;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'username' => fake()->userName(),
            'contact_platform' => fake()->randomElement(ContactPlatform::cases()),
            'phone' => null,
            'notes' => null,
        ];
    }
}
