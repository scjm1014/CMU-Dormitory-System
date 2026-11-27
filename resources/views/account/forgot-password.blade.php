<x-student-auth-layout title="Account recovery" heading="Forgot your password?" description="Enter your account email to request a password reset link.">
    <form class="d-grid gap-4" method="post" action="{{ route('password.email') }}">
        @csrf
        <div>
            <label class="form-label" for="email">Email address</label>
            <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" placeholder="you@cmu.edu.ph" @class(['form-control', 'is-invalid' => $errors->has('email')]) required>
        </div>

        <button class="btn btn-primary w-100">Send reset link</button>
    </form>

    <x-slot:footer>
        <a href="{{ route('login') }}">Back to sign in</a>
    </x-slot:footer>
</x-student-auth-layout>
