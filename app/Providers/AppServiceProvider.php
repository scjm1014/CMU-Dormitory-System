<?php

namespace App\Providers;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn (): Password => Password::min(12)->rules([
            function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && (strlen($value) > 72 || str_contains($value, chr(0)))) {
                    $fail('Passwords must use at most 72 bytes and cannot contain null characters.');
                }
            },
        ]));
        Gate::define('manage-users', fn (User $user): bool => $user->is_active && $user->isManager());
        Gate::define('manage-dormitory', fn (User $user): bool => $user->is_active && $user->isManager());
        Gate::define('apply-for-housing', fn (User $user): bool => $user->is_active && $user->role === User::APPLICANT);
        Gate::define('view-concerns', fn (User $user): bool => $user->is_active && in_array($user->role, [User::RESIDENT, User::MANAGER], true));
        Gate::define('submit-concerns', fn (User $user): bool => $user->is_active && $user->role === User::RESIDENT);
    }
}
