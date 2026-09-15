<?php

namespace Database\Factories;

use App\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;

class ActivityFactory extends Factory
{
    public function definition(): array
    {
        return ['trip_id' => Trip::factory(), 'title' => fake()->sentence(3), 'activity_date' => '2026-12-11', 'is_completed' => false];
    }
}
