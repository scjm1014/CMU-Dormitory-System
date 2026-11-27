<?php

namespace Database\Factories;

use App\Models\ResidentConcern;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConcernUpdateFactory extends Factory
{
    public function definition(): array
    {
        return ['resident_concern_id' => ResidentConcern::factory(), 'actor_id' => User::factory(['role' => User::MANAGER]),
            'status' => 'in_progress', 'remarks' => fake()->sentence()];
    }
}
