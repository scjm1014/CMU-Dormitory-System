<x-student-auth-layout class="student-auth-registration" title="Create account" heading="Create your account" description="Start your CMU dormitory application with your student details.">
    <form class="d-grid gap-2" method="post" action="{{ route('register.store') }}">
        @csrf
        <div>
            <label class="form-label" for="name">Full name</label>
            <input id="name" name="name" autocomplete="name" value="{{ old('name') }}" placeholder="Enter your full name" @class(['form-control', 'is-invalid' => $errors->has('name')]) required>
        </div>
        <div>
            <label class="form-label" for="email">Email address</label>
            <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" placeholder="you@cmu.edu.ph" @class(['form-control', 'is-invalid' => $errors->has('email')]) required>
        </div>

        <x-student-auth-password id="password" label="Password" autocomplete="new-password" minlength="12" aria-describedby="password-help" placeholder="Create a password">
            <p id="password-help" class="form-text mb-0">Use at least 12 characters.</p>
        </x-student-auth-password>

        <x-student-auth-password id="password_confirmation" label="Confirm password" autocomplete="new-password" placeholder="Re-enter your password" />

        <button class="btn btn-primary w-100">Create account</button>
    </form>

    <x-slot:footer>
        <a href="{{ route('login') }}">Already have an account? Sign in</a>
    </x-slot:footer>
</x-student-auth-layout>
