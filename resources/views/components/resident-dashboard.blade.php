@props(['user', 'assignment', 'outstanding', 'concerns', 'latestUpdate'])

<header class="mb-4">
    <h1>Welcome home, {{ $user->name }}</h1>
    <p class="text-secondary mb-0">Your assigned room, balance, and service requests at a glance.</p>
</header>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <section class="portal-panel p-4 h-100">
            <h2 class="h5">Room assignment</h2>
            @if ($assignment)
                <x-resident-room-summary :assignment="$assignment" />
            @else
                <p class="text-secondary">There is no current assignment on your account.</p>
            @endif
            <a class="btn btn-outline-success" href="{{ route('assignments.mine') }}">View room &amp; bed</a>
        </section>
    </div>
    <div class="col-md-6">
        <section class="portal-panel p-4 h-100">
            <h2 class="h5">Balance due</h2>
            <p class="student-portal-value">₱{{ number_format($outstanding->balance / 100, 2) }}</p>
            @if ($outstanding->earliest_due)
                <p><x-status-badge variant="warning" class="rounded-pill">Earliest due {{ \Illuminate\Support\Carbon::parse($outstanding->earliest_due)->format('M j, Y') }}</x-status-badge></p>
            @endif
            <a class="btn btn-primary" href="{{ route('bills.index') }}">View bills</a>
        </section>
    </div>
</div>

<section class="portal-panel p-4 mb-4">
    <h2 class="h5 mb-3">Your service requests</h2>
    <x-resident-concern-table :concerns="$concerns" />
    <div class="d-flex flex-wrap gap-2 mt-3">
        @can('submit-concerns')
            <a class="btn btn-primary" href="{{ route('concerns.index', ['type' => 'maintenance']) }}#new-concern">New maintenance request</a>
            <a class="btn btn-outline-success" href="{{ route('concerns.index', ['type' => 'complaint']) }}#new-concern">File complaint</a>
        @endcan
        <a class="btn btn-outline-success" href="{{ route('concerns.index') }}">View all requests</a>
    </div>
</section>

<section class="portal-panel p-4">
    <h2 class="h5">Latest updates</h2>
    @if ($latestUpdate)
        <form method="post" action="{{ route('notifications.open', $latestUpdate->id) }}" class="mb-3">
            @csrf
            <button class="btn btn-link text-start p-0 fw-semibold">{{ $latestUpdate->data['subject'] }}</button>
            <p class="small text-secondary mb-0">{{ $latestUpdate->created_at->timezone('Asia/Manila')->format('M j, Y') }}</p>
        </form>
    @else
        <p class="text-secondary">No notifications yet.</p>
    @endif
    <a class="btn btn-outline-success" href="{{ route('notifications.index') }}">View notifications</a>
</section>
