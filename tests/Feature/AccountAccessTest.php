<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Payment;
use App\Models\ResidentConcern;
use App\Models\RoomAssignment;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeding_does_not_provision_an_applicant_login(): void
    {
        $this->seed();
        $this->assertDatabaseCount('users', 0);

        $this->post(route('login.store'), ['email' => 'test@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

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

    public function test_an_active_user_can_reset_their_password_with_a_single_use_link(): void
    {
        Notification::fake();
        $account = User::factory()->create();

        $this->get(route('login'))->assertOk()->assertSee(route('password.request'));
        $this->get(route('password.request'))->assertOk()->assertSee(route('password.email'));

        $this->post(route('password.email'), ['email' => strtoupper($account->email)])
            ->assertRedirectToRoute('password.request')
            ->assertSessionHas('status');

        $notification = Notification::sent($account, ResetPassword::class)->sole();
        $this->get($notification->toMail($account)->actionUrl)
            ->assertOk()
            ->assertSee(route('password.update'));

        $credentials = [
            'email' => $account->email,
            'token' => $notification->token,
            'password' => 'new-fictional-password',
            'password_confirmation' => 'new-fictional-password',
        ];

        $this->post(route('password.update'), $credentials)->assertRedirectToRoute('login');
        $this->assertTrue(Hash::check($credentials['password'], $account->refresh()->password));

        $this->post(route('password.update'), $credentials)->assertSessionHasErrors('email');
    }

    public function test_reset_requests_show_the_same_response_for_inactive_and_unknown_accounts(): void
    {
        Notification::fake();
        $inactive = User::factory()->create(['is_active' => false]);

        foreach ([$inactive->email, 'unknown@example.test'] as $email) {
            $this->post(route('password.email'), ['email' => $email])
                ->assertRedirectToRoute('password.request')
                ->assertSessionHas('status', 'If an active account matches this email, you will receive a reset link.');
        }

        Notification::assertNothingSent();
    }

    public function test_resident_portal_only_shows_own_requests_and_unsettled_balance(): void
    {
        $resident = User::factory()->create(['role' => User::RESIDENT]);
        $assignment = RoomAssignment::factory()->create(['user_id' => $resident->id]);
        $pending = Bill::factory()->create(['user_id' => $resident->id, 'amount_centavos' => 125000]);
        $paid = Bill::factory()->create(['user_id' => $resident->id, 'amount_centavos' => 990099]);
        Bill::factory()->create(['amount_centavos' => 870000]);

        Payment::factory()->create(['bill_id' => $pending->id, 'status' => Payment::REVIEW]);
        Payment::factory()->create(['bill_id' => $paid->id, 'status' => Payment::VERIFIED]);
        ResidentConcern::factory()->create(['user_id' => $resident->id, 'subject' => 'My broken fan']);
        ResidentConcern::factory()->create(['subject' => 'Private issue for another resident']);

        $this->actingAs($resident)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1,250.00')
            ->assertSee('My broken fan')
            ->assertDontSee('Private issue for another resident');

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Assigned residence')
            ->assertSee($assignment->bed->label);

        $this->get(route('concerns.index', ['type' => 'maintenance']))
            ->assertOk()
            ->assertSee('New maintenance request')
            ->assertSee('My broken fan')
            ->assertDontSee('Private issue for another resident');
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
