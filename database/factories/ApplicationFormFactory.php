<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ApplicationFormFactory extends Factory
{
    public function definition(): array
    {
        return ['version' => fake()->unique()->numberBetween(2, 999999), 'title' => 'Sample application', 'sections' => []];
    }
}
