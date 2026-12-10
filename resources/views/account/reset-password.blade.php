<x-student-auth-layout title="Reset password" heading="Choose a new password" description="Enter your account email and choose a new password.">
    <form class="d-grid gap-3" method="post" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ request()->route('token') }}">
        <div>
            <label class="form-label" for="email">Email address</label>
            <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email', request()->query('email')) }}" @class(['form-control', 'is-invalid' => $errors->has('email')]) required>
        </div>

        <x-student-auth-password id="password" label="New password" autocomplete="new-password" minlength="12" aria-describedby="password-help">
            <p id="password-help" class="form-text mb-0">Use at least 12 characters.</p>
        </x-student-auth-password>

        <x-student-auth-password id="password_confirmation" label="Confirm password" autocomplete="new-password" minlength="12" />

        <button class="btn btn-primary w-100">Reset password</button>
    </form>

    <x-slot:footer>
        <a href="{{ route('password.request') }}">Request another reset link</a>
    </x-slot:footer>
</x-student-auth-layout>
