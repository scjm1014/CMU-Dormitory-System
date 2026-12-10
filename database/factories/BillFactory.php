<?php

namespace Database\Factories;

use App\Models\Dormitory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BillFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(['role' => User::RESIDENT]),
            'dormitory_id' => Dormitory::factory(),
            'created_by' => User::factory(['role' => User::MANAGER]),
            'reference' => fake()->unique()->bothify('CMU-######??'),
            'description' => 'Sample dormitory bill',
            'amount_centavos' => 120000,
            'due_date' => now()->addWeek()->toDateString(),
        ];
    }
}
