<?php

namespace Database\Factories;

use App\Models\DormitoryApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

class QuestionnaireResponseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'dormitory_application_id' => DormitoryApplication::factory(),
            'criterion' => 'sleep',
            'response' => ['choice' => 'before_11'],
            'importance' => 1,
        ];
    }
}
