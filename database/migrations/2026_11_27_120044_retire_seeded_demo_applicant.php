<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $demoAccount = DB::table('users')
            ->where('email', 'test@example.com')
            ->where('name', 'Test User')
            ->where('role', 'applicant')
            ->where('is_active', true)
            ->whereNotNull('email_verified_at');

        $passwordHash = $demoAccount->value('password');

        if (is_string($passwordHash) && password_verify('password', $passwordHash)) {
            $demoAccount->where('password', $passwordHash)->update(['is_active' => false]);
        }
    }

    public function down(): void
    {
        // Keep the retired demo credentials disabled after rollback.
    }
};
