<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ResidentConcernFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(['role' => User::RESIDENT]), 'type' => 'maintenance',
            'subject' => fake()->sentence(4), 'category' => 'Facilities', 'description' => fake()->paragraph()];
    }
}
