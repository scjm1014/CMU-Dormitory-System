<?php

namespace Database\Factories;

use App\Models\Dormitory;
use Illuminate\Database\Eloquent\Factories\Factory;

class RoomFactory extends Factory
{
    public function definition(): array
    {
        return ['dormitory_id' => Dormitory::factory(), 'number' => fake()->unique()->numerify('###'), 'capacity' => 2];
    }
}
