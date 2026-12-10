<?php

namespace Database\Factories;

use App\Models\ApplicationForm;
use App\Models\DormitoryApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DormitoryApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'application_form_id' => ApplicationForm::factory(),
            'status' => DormitoryApplication::SUBMITTED,
            'answers' => [],
        ];
    }
}
