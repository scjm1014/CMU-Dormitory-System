@php($destination = auth()->check() ? route('dashboard') : route('login'))

<x-portal-layout title="Opening the portal">
    <x-slot:guestPage>
        <main id="main-content" class="portal-loading d-grid align-items-center text-center px-3" data-portal-loading>
            <div class="mx-auto">
                <img class="portal-loading-logo img-fluid mb-4" src="{{ asset('images/cmu-logo.png') }}" width="4374" height="1588" alt="Central Mindanao University">
                <div class="d-flex align-items-center justify-content-center gap-2 mb-3" role="status">
                    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    <span>Opening the dormitory portal…</span>
                </div>
                <a class="btn btn-outline-light btn-sm" href="{{ $destination }}">Continue to {{ auth()->check() ? 'dashboard' : 'sign in' }}</a>
            </div>
        </main>
    </x-slot:guestPage>
</x-portal-layout>
