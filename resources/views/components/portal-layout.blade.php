@props(['title'])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | CMU Dormitory Services</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="visually-hidden-focusable" href="#main-content">Skip to content</a>
    <header class="portal-header">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3 py-3">
            <a href="{{ route('home') }}" class="portal-brand text-decoration-none d-flex align-items-center gap-3">
                <span class="brand-initials" aria-hidden="true">CMU</span>
                <span><strong>Central Mindanao University</strong><small>Dormitory Services</small></span>
            </a>
            <nav aria-label="Account navigation" class="d-flex align-items-center gap-3">
                @auth
                    <a href="{{ route('notifications.index') }}">Notifications @if ($unreadCount = auth()->user()->unreadNotifications()->count()) <span class="badge text-bg-warning">{{ $unreadCount }}</span> @endif</a>
                    <details class="portal-account-menu">
                        <summary class="btn btn-sm btn-outline-light">
                            <span class="portal-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                            Account
                        </summary>
                        <div class="portal-account-links rounded shadow-sm p-2">
                            <a class="portal-nav d-block" href="{{ route('dashboard') }}">My portal</a>
                            <a class="portal-nav d-block" href="{{ route('profile.edit') }}">My profile</a>
                            <form method="post" action="{{ route('logout') }}">
                                @csrf
                                <button class="btn btn-link portal-nav">Sign out</button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}">Sign in</a>
                    <a class="btn btn-sm btn-warning fw-semibold" href="{{ route('register') }}">Create account</a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="main-content" class="container py-4 py-lg-5">
        @auth
            <div class="row g-4">
                <div class="col-lg-3">
                    <nav class="portal-panel p-3 d-grid gap-1" aria-label="Portal navigation">
                        <p class="mb-1 small text-secondary">{{ ucfirst((string) auth()->user()->role) }} portal</p>
                        <a @class(['portal-nav', 'current' => request()->routeIs('dashboard', 'manage.dashboard')]) href="{{ route('dashboard') }}">Overview</a>
                        <a @class(['portal-nav', 'current' => request()->routeIs('profile.*')]) href="{{ route('profile.edit') }}">My profile</a>
                        <a @class(['portal-nav', 'current' => request()->routeIs('bills.*')]) href="{{ route('bills.index') }}">Billing and payments</a>
                        <a @class(['portal-nav', 'current' => request()->routeIs('announcements.*')]) href="{{ route('announcements.index') }}">Announcements</a>
                        @can('view-concerns')
                            <a @class(['portal-nav', 'current' => request()->routeIs('concerns.*')]) href="{{ route('concerns.index') }}">Maintenance and complaints</a>
                        @endcan
                        @can('manage-dormitory')
                            <a @class(['portal-nav', 'current' => request()->routeIs('manage.dormitories.*')]) href="{{ route('manage.dormitories.index') }}">Dormitories and rooms</a>
                            <a @class(['portal-nav', 'current' => request()->routeIs('manage.assignments.*')]) href="{{ route('manage.assignments.index') }}">Bed assignments</a>
                            <a @class(['portal-nav', 'current' => request()->routeIs('manage.matching.*')]) href="{{ route('manage.matching.index') }}">Roommate matching</a>
                            <a @class(['portal-nav', 'current' => request()->routeIs('manage.reports.*')]) href="{{ route('manage.reports.index') }}">Reports</a>
                            <a @class(['portal-nav', 'current' => request()->routeIs('manage.applications.*')]) href="{{ route('manage.applications.index') }}">Application review</a>
                            <a @class(['portal-nav', 'current' => request()->routeIs('manage.form.*')]) href="{{ route('manage.form.edit') }}">Application form builder</a>
                        @else
                            <a @class(['portal-nav', 'current' => request()->routeIs('applications.*')]) href="{{ route('applications.index') }}">My applications</a>
                            @if (auth()->user()->role === \App\Models\User::RESIDENT)
                                <a @class(['portal-nav', 'current' => request()->routeIs('assignments.mine')]) href="{{ route('assignments.mine') }}">My room</a>
                            @endif
                        @endcan
                        @can('manage-users')
                            <a @class(['portal-nav', 'current' => request()->routeIs('manage.users.*')]) href="{{ route('manage.users.index') }}">User management</a>
                        @endcan
                    </nav>
                </div>
                <div class="col-lg-9">
                    <x-portal-feedback />
                    {{ $slot }}
                </div>
            </div>
        @else
            <x-portal-feedback />
            {{ $slot }}
        @endauth
    </main>
</body>
</html>
