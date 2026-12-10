<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class DormitoryFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->company().' Hall'];
    }
}
