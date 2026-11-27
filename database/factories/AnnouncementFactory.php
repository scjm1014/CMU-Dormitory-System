<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AnnouncementFactory extends Factory
{
    public function definition(): array
    {
        return ['title' => fake()->sentence(4), 'body' => fake()->paragraph(), 'published_by' => User::factory(['role' => User::MANAGER])];
    }
}
