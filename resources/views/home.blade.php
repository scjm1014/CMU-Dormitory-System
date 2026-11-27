<x-portal-layout title="Student housing">
    <section class="portal-hero">
        <div class="p-4 p-lg-5">
            <p class="fw-semibold mb-3">Central Mindanao University</p>
            <h1 class="display-4 fw-semibold mb-3">Dormitory services</h1>
            <p class="lead mb-4">Apply for university housing and keep track of your dormitory application, room assignment, and payments.</p>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-warning fw-semibold" href="{{ auth()->check() ? route('dashboard') : route('register') }}">
                    {{ auth()->check() ? 'Open my portal' : 'Create an applicant account' }}
                </a>
                @guest
                    <a class="btn btn-outline-light" href="{{ route('login') }}">Sign in to your account</a>
                @endguest
            </div>
        </div>
        <figure class="portal-hero-photo m-0">
            <img src="{{ asset('images/housing-exterior-placeholder.png') }}" alt="Illustrative exterior of a fictional student residence" width="1536" height="1024">
            <figcaption>Illustrative housing photo</figcaption>
        </figure>
    </section>
</x-portal-layout>
