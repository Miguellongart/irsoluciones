<?php

namespace Database\Factories;

use App\Enums\Segment;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '+54911'.fake()->unique()->numerify('########'),
            'email' => fake()->safeEmail(),
            'segment' => Segment::Hogar,
        ];
    }
}
