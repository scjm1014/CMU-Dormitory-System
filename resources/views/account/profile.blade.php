<x-portal-layout title="My profile">
    <h1 class="h2 mb-4">My profile</h1>
    <section class="portal-panel p-4 mb-4">
        <h2 class="h5">Account details</h2>
        <p class="text-secondary">{{ auth()->user()->email }}</p>
        <form method="post" action="{{ route('profile.update') }}">
            @csrf
            @method('PATCH')
            <label class="form-label" for="name">Full name</label>
            <input id="name" name="name" autocomplete="name" class="form-control mb-3" value="{{ old('name', auth()->user()->name) }}" required>
            <button class="btn btn-primary">Save profile</button>
        </form>
    </section>
    <section class="portal-panel p-4">
        <h2 class="h5 mb-3">Change password</h2>
        <form method="post" action="{{ route('profile.password') }}">
            @csrf
            @method('PUT')
            <label class="form-label" for="current_password">Current password</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="form-control mb-3" required>
            <label class="form-label" for="password">New password</label>
            <input id="password" name="password" type="password" minlength="12" autocomplete="new-password" class="form-control mb-3" required>
            <label class="form-label" for="password_confirmation">Confirm new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="form-control mb-3" required>
            <button class="btn btn-primary">Update password</button>
        </form>
    </section>
    @if (config('dormitory.diversity_enabled') && ! auth()->user()->isManager())
        <x-diversity-profile :profile="auth()->user()->diversity_profile ?? []" />
    @endif
</x-portal-layout>
