<x-portal-layout title="Notifications">
    @php($residentPortal = auth()->user()->role === \App\Models\User::RESIDENT)

    @if (! auth()->user()->isManager())
        <header class="mb-4">
            <h1>Notifications</h1>
            <p class="text-secondary mb-0">{{ $residentPortal ? 'Updates about your payments, room, and service requests.' : 'Application updates and other dormitory notices.' }}</p>
        </header>
        <section class="portal-panel p-4">
            <h2 class="h5 mb-3">{{ $residentPortal ? 'Resident updates' : 'Updates' }}</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th scope="col">Notification</th><th scope="col">Received</th></tr></thead>
                    <tbody>
                        @forelse ($notifications as $notification)
                            <tr>
                                <td>
                                    <form method="post" action="{{ route('notifications.open', $notification->id) }}" class="d-flex flex-wrap align-items-center gap-2">
                                        @csrf
                                        <button class="btn btn-link text-start p-0">{{ $notification->data['subject'] }}</button>
                                        @if (!$notification->read_at)<x-status-badge variant="warning">Unread</x-status-badge>@endif
                                    </form>
                                </td>
                                <td>{{ $notification->created_at->timezone('Asia/Manila')->format('M j, Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2">You have no notifications yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $notifications->links('pagination::bootstrap-5') }}
        </section>
        @if ($residentPortal)
            <section class="portal-panel p-4 mt-4">
                <h2 class="h5">Payment verification</h2>
                <p class="text-secondary">Open Billing &amp; payments to see the review status and history for each bill.</p>
                <a class="btn btn-outline-success" href="{{ route('bills.index') }}">View payment details</a>
            </section>
        @endif
    @else
        <section class="portal-panel p-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h1 class="h2 mb-0">Operations notifications</h1>
                <a class="btn btn-outline-success btn-sm" href="{{ route('announcements.index') }}">Announcements</a>
            </div>
            @forelse ($notifications as $notification)
                <form method="post" action="{{ route('notifications.open', $notification->id) }}" class="d-flex flex-wrap align-items-center gap-2 border-top py-3">
                    @csrf
                    <button class="btn btn-link text-start ps-0">{{ $notification->data['subject'] }}</button>
                    @if (!$notification->read_at)<x-status-badge variant="warning">Unread</x-status-badge>@endif
                    <time class="text-secondary ms-auto small">{{ $notification->created_at->timezone('Asia/Manila')->format('M j, Y') }}</time>
                </form>
            @empty
                <p>You have no notifications yet.</p>
            @endforelse
            {{ $notifications->links('pagination::bootstrap-5') }}
        </section>
        <section class="portal-panel p-4 mt-4">
            <h2 class="h5">Review queues</h2>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-primary" href="{{ route('manage.applications.index', ['status' => 'submitted']) }}">Review applications</a>
                <a class="btn btn-outline-success" href="{{ route('bills.index') }}">Review bills and payments</a>
                <a class="btn btn-outline-success" href="{{ route('concerns.index', ['type' => 'maintenance']) }}">View maintenance requests</a>
            </div>
        </section>
    @endif
</x-portal-layout>
