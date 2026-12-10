@props(['title', 'heading', 'description', 'portalLabel' => 'Student portal'])

<x-portal-layout :title="$title">
    <x-slot:guestPage>
        <div {{ $attributes->class('student-auth') }}>
            <aside class="student-auth-brand d-flex flex-column justify-content-between">
                <img class="student-auth-photo" src="{{ asset('images/cmu-campus-auth.png') }}" alt="">
                <a class="student-auth-university text-decoration-none" href="{{ route('home') }}">
                    <img class="student-auth-logo" src="{{ asset('images/cmu-logo.png') }}" width="4374" height="1588" alt="Central Mindanao University home">
                </a>

                <div class="student-auth-brand-copy d-none d-lg-block">
                    <p class="student-auth-tagline fw-semibold">Home Away<br>from Home.</p>
                    <p class="student-auth-brand-description">Apply for a dormitory, share roommate preferences, track payments, and stay connected with Central Mindanao University housing.</p>
                    <p class="student-auth-brand-label small mb-0">Official CMU Dormitory Management System</p>
                </div>
            </aside>

            <main id="main-content" class="student-auth-main">
                <div class="student-auth-page mx-auto w-100">
                    <p class="student-auth-eyebrow text-center fw-bold">{{ $portalLabel }} / {{ $title }}</p>
                    <section class="card student-auth-card" aria-labelledby="student-auth-heading">
                        <h1 id="student-auth-heading" class="h2 fw-semibold">{{ $heading }}</h1>
                        <p class="student-auth-description">{{ $description }}</p>

                        <x-portal-feedback />
                        {{ $slot }}

                        <p class="student-auth-footer text-center mb-0">{{ $footer }}</p>
                    </section>
                </div>
            </main>
        </div>
    </x-slot:guestPage>
</x-portal-layout>
