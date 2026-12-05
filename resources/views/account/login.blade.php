<x-student-auth-layout title="Sign in" portal-label="CMU Dormitory Portal" heading="Welcome back" description="Use your account email to continue to CMU Dormitory Services.">
    <form class="d-grid gap-4" method="post" action="{{ route('login.store') }}">
        @csrf
        <div>
            <label class="form-label" for="email">Email address</label>
            <input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" placeholder="you@cmu.edu.ph" @class(['form-control', 'is-invalid' => $errors->has('email')]) required>
        </div>

        <x-student-auth-password id="password" label="Password" autocomplete="current-password" placeholder="Enter your password" />

        <a class="student-auth-link ms-auto" href="{{ route('password.request') }}">Forgot password?</a>

        <button class="btn btn-primary w-100">Sign in</button>
    </form>

    <x-slot:footer>
        <a href="{{ route('register') }}">New student? Create an account</a>
    </x-slot:footer>
</x-student-auth-layout>
