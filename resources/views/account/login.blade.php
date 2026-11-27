<x-portal-layout title="Sign in">
    <section class="portal-panel auth-panel mx-auto p-4 p-md-5">
        <h1 class="h2 mb-4">Sign in</h1>
        <form method="post" action="{{ route('login.store') }}">
            @csrf
            <label class="form-label" for="email">Email address</label>
            <input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" class="form-control mb-3" required>
            <label class="form-label" for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" class="form-control mb-4" required>
            <button class="btn btn-primary w-100">Sign in</button>
        </form>
        <p class="mt-4 mb-0">New applicant? <a href="{{ route('register') }}">Create an account</a></p>
    </section>
</x-portal-layout>
