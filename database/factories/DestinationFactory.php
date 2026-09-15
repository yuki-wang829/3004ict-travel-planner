<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class DestinationFactory extends Factory
{
    public function definition(): array
    {
        return ['city' => fake()->unique()->city(), 'country' => fake()->country(), 'description' => null];
    }
}
