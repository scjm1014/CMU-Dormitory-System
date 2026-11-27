<header class="portal-header">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3 py-3">
        <a href="{{ route('home') }}" class="portal-brand text-decoration-none d-flex align-items-center gap-3">
            <span class="brand-initials" aria-hidden="true">CMU</span>
            <span><strong>Central Mindanao University</strong><small>Dormitory Services</small></span>
        </a>
        <nav aria-label="Account navigation" class="d-flex align-items-center gap-3">
            @auth
                <a href="{{ route('notifications.index') }}">Notifications @if ($unreadCount = auth()->user()->unreadNotifications()->count()) <x-status-badge variant="warning">{{ $unreadCount }}</x-status-badge> @endif</a>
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
