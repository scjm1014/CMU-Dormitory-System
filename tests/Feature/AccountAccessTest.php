<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_only_an_active_applicant(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Test Applicant',
            'email' => 'APPLICANT@example.test',
            'password' => 'fictional-password',
            'password_confirmation' => 'fictional-password',
            'role' => User::MANAGER,
            'is_active' => false,
        ])->assertRedirectToRoute('dashboard');

        $account = User::where('email', 'applicant@example.test')->sole();
        $this->assertSame(User::APPLICANT, $account->role);
        $this->assertTrue($account->is_active);
        $this->assertTrue(Hash::check('fictional-password', $account->password));
        $this->assertAuthenticatedAs($account);
    }

    public function test_an_active_user_can_sign_in_and_out(): void
    {
        $account = User::factory()->create();

        $this->post(route('login.store'), ['email' => $account->email, 'password' => 'password'])
            ->assertRedirectToRoute('dashboard');
        $this->assertAuthenticatedAs($account);
        $this->get(route('dashboard'))->assertOk()->assertSee($account->name);

        $this->post(route('logout'))->assertRedirectToRoute('home');
        $this->assertGuest();
        $this->get(route('profile.edit'))->assertRedirectToRoute('login');
    }

    public function test_an_inactive_account_cannot_use_a_new_or_existing_session(): void
    {
        $account = User::factory()->create(['is_active' => false]);

        $this->post(route('login.store'), ['email' => $account->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($account)->get(route('dashboard'))->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    #[DataProvider('studentRoles')]
    public function test_students_cannot_read_or_modify_managed_accounts(string $role): void
    {
        $student = User::factory()->create(['role' => $role]);
        $otherAccount = User::factory()->create();

        $this->actingAs($student)->get(route('manage.users.index'))->assertForbidden();
        $this->patch(route('manage.users.update', $otherAccount), [
            'role' => User::MANAGER,
            'is_active' => true,
        ])->assertForbidden();
        $this->assertSame(User::APPLICANT, $otherAccount->refresh()->role);
    }

    public static function studentRoles(): array
    {
        return [[User::APPLICANT], [User::RESIDENT]];
    }

    public function test_a_manager_can_search_for_and_update_an_account(): void
    {
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $account = User::factory()->create(['name' => 'Student <example>']);

        $this->actingAs($manager)->get(route('manage.users.index', ['search' => 'Student']))
            ->assertOk()->assertSee($account->name)->assertDontSee($account->name, false);
        $this->patch(route('manage.users.update', $account), [
            'role' => User::RESIDENT,
            'is_active' => false,
        ])->assertRedirect();

        $account->refresh();
        $this->assertSame(User::RESIDENT, $account->role);
        $this->assertFalse($account->is_active);
    }

    public function test_a_manager_cannot_disable_their_own_account(): void
    {
        $manager = User::factory()->create(['role' => User::MANAGER]);

        $this->actingAs($manager)->patch(route('manage.users.update', $manager), [
            'role' => User::RESIDENT,
            'is_active' => false,
        ])->assertForbidden();

        $this->assertTrue($manager->refresh()->is_active);
        $this->assertTrue($manager->isManager());
    }

    public function test_profile_and_password_changes_apply_only_to_the_signed_in_account(): void
    {
        $account = User::factory()->create();

        $this->actingAs($account)->patch(route('profile.update'), [
            'name' => 'New Name',
            'role' => User::MANAGER,
        ])->assertRedirect();
        $this->put(route('profile.password'), [
            'current_password' => 'wrong-password',
            'password' => 'new-fictional-password',
            'password_confirmation' => 'new-fictional-password',
        ])->assertSessionHasErrors('current_password');
        $this->put(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'new-fictional-password',
            'password_confirmation' => 'new-fictional-password',
        ])->assertSessionHasNoErrors();

        $account->refresh();
        $this->assertSame('New Name', $account->name);
        $this->assertSame(User::APPLICANT, $account->role);
        $this->assertTrue(Hash::check('new-fictional-password', $account->password));
    }
}
