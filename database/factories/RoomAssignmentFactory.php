<?php

namespace Database\Factories;

use App\Models\Bed;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class RoomAssignmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bed_id' => Bed::factory(),
            'user_id' => User::factory(['role' => User::RESIDENT]),
            'assigned_by' => User::factory(['role' => User::MANAGER]),
        ];
    }
}
