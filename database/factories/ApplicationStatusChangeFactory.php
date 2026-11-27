<?php

namespace Database\Factories;

use App\Models\DormitoryApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ApplicationStatusChangeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'dormitory_application_id' => DormitoryApplication::factory(),
            'actor_id' => User::factory(),
            'status' => DormitoryApplication::SUBMITTED,
        ];
    }
}
