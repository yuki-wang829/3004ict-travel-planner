<?php

namespace Database\Factories;

use App\Models\Destination;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TripFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'destination_id' => Destination::factory(), 'title' => fake()->sentence(3), 'start_date' => '2026-12-10', 'end_date' => '2026-12-20', 'status' => 'planning'];
    }
}
