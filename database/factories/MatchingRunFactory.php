<?php

namespace Database\Factories;

use App\Models\Dormitory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MatchingRunFactory extends Factory
{
    public function definition(): array
    {
        return [
            'dormitory_id' => Dormitory::factory(),
            'created_by' => User::factory(['role' => User::MANAGER]),
            'result' => ['status' => 'stable', 'pairs' => [], 'ranks' => [], 'unmatched' => [], 'profiles' => []],
        ];
    }
}
