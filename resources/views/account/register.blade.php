<x-portal-layout title="Create an applicant account">
    <section class="portal-panel auth-panel mx-auto p-4 p-md-5">
        <h1 class="h2 mb-4">Create an applicant account</h1>
        <form method="post" action="{{ route('register.store') }}">
            @csrf
            <label class="form-label" for="name">Full name</label>
            <input id="name" name="name" autocomplete="name" value="{{ old('name') }}" class="form-control mb-3" required>
            <label class="form-label" for="email">Email address</label>
            <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" class="form-control mb-3" required>
            <label class="form-label" for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" aria-describedby="password-help" class="form-control" required>
            <p id="password-help" class="form-text mb-3">Use at least 12 characters.</p>
            <label class="form-label" for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="form-control mb-4" required>
            <button class="btn btn-primary w-100">Create account</button>
        </form>
        <p class="mt-4 mb-0">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
    </section>
</x-portal-layout>
