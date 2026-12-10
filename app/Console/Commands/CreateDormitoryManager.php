<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CreateDormitoryManager extends Command
{
    protected $signature = 'dormitory:create-manager';

    protected $description = 'Create an initial dormitory manager using a masked password prompt';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Full name'));
        $email = mb_strtolower(trim((string) $this->ask('Email address')));
        $password = $this->secret('Password');
        $confirmation = $this->secret('Confirm password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Password::default()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User($validator->validated());
        $user->forceFill(['role' => User::MANAGER, 'is_active' => true])->save();
        $this->info('Dormitory manager created.');

        return self::SUCCESS;
    }
}
