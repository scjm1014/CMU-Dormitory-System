<x-portal-layout title="Notifications">
    <section class="portal-panel p-4">
        <h1 class="h2 mb-3">Notifications</h1>
        @forelse ($notifications as $notification)
            <form method="post" action="{{ route('notifications.open', $notification->id) }}" class="d-flex align-items-center gap-2 border-top py-2">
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
</x-portal-layout>
