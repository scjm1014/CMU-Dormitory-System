<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\DormitoryApplication;
use App\Models\Payment;
use App\Models\ResidentConcern;
use App\Models\RoomAssignment;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function dashboard(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->isManager()) {
            return to_route('manage.dashboard');
        }

        $application = $user->dormitoryApplications()->latest('id')->first();
        if ($user->role === User::APPLICANT) {
            return view('account.dashboard', compact('user', 'application'));
        }

        $assignment = $this->activeAssignment($user);
        $outstanding = Bill::query()->whereBelongsTo($user, 'student')
            ->whereDoesntHave('payments', fn ($query) => $query->where('status', Payment::VERIFIED))
            ->selectRaw('COALESCE(SUM(amount_centavos), 0) as balance, MIN(due_date) as earliest_due')
            ->toBase()->first();
        $concerns = ResidentConcern::query()->whereBelongsTo($user, 'resident')->latest('updated_at')->latest('id')->limit(5)->get();
        $latestUpdate = $user->notifications()->first();

        return view('account.dashboard', compact('user', 'application', 'assignment', 'outstanding', 'concerns', 'latestUpdate'));
    }

    public function profile(Request $request): View
    {
        $user = $request->user();
        $assignment = $user->role === User::RESIDENT ? $this->activeAssignment($user) : null;
        $application = $user->role === User::RESIDENT
            ? $user->dormitoryApplications()->where('status', DormitoryApplication::APPROVED)
                ->when($assignment?->dormitory_application_id, fn ($query, $id) => $query->whereKey($id))
                ->with('history')->latest('id')->first()
            : null;

        return view('account.profile', compact('assignment', 'application'));
    }

    private function activeAssignment(User $user): ?RoomAssignment
    {
        return $user->roomAssignments()->active()->with('bed.room.dormitory')->first();
    }

    public function register(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Password::default()],
        ]);

        try {
            $user = User::create($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => 'email'])]);
        }
        Auth::login($user);
        $request->session()->regenerate();

        return to_route('dashboard');
    }

    public function login(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true])) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function sendPasswordResetLink(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $credentials = $request->validate(['email' => ['required', 'email', 'max:255']]);

        PasswordBroker::sendResetLink([...$credentials, 'is_active' => true]);

        return to_route('password.request')->with('status', 'If an active account matches this email, you will receive a reset link.');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'token' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::default()],
        ]);

        $status = PasswordBroker::reset([...$credentials, 'is_active' => true], function (User $user, string $password): void {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('passwords.token')]);
        }

        return to_route('login')->with('status', __($status));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $request->user()->update($data);

        return back()->with('status', 'Profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::default()],
        ]);

        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        return back()->with('status', 'Password updated.');
    }

    private function normalizeEmail(Request $request): void
    {
        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => mb_strtolower(trim($email))]);
        }
    }
}
