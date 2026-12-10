<x-portal-layout title="Announcements">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h1 class="h2 mb-0">{{ auth()->user()->isManager() ? 'Dormitory announcements' : 'Announcements' }}</h1>
        <a class="btn btn-outline-success btn-sm" href="{{ route('notifications.index') }}">Notifications</a>
    </div>
    @if (auth()->user()->role === \App\Models\User::APPLICANT)
        <p class="text-secondary mb-4">Dormitory notices and information for applicants.</p>
    @endif
    @if (auth()->user()->role === \App\Models\User::RESIDENT)
        <p class="text-secondary mb-4">Read notices from your dormitory manager.</p>
    @endif
    @can('manage-dormitory')
        <section class="portal-panel p-4 mb-4">
            <h2 class="h5">Publish an announcement</h2>
            <p class="text-secondary small">Published notices are sent to active accounts.</p>
            <form method="post" action="{{ route('manage.announcements.publish') }}">
                @csrf
                <label class="d-block mb-3">Title<input name="title" class="form-control" value="{{ old('title') }}" maxlength="150" required></label>
                <label class="d-block mb-3">Message<textarea name="body" class="form-control" maxlength="5000" required>{{ old('body') }}</textarea></label>
                <button class="btn btn-primary">Publish announcement</button>
            </form>
        </section>
    @endcan
    @forelse ($announcements as $announcement)
        <article class="portal-panel p-4 mb-3">
            <h2 class="h5">{{ $announcement->title }}</h2>
            <p class="text-secondary small">{{ $announcement->created_at->timezone('Asia/Manila')->format('M j, Y') }}</p>
            <p class="mb-0 preserve-line-breaks">{{ $announcement->body }}</p>
        </article>
    @empty
        <p>No announcements have been published.</p>
    @endforelse
    {{ $announcements->links('pagination::bootstrap-5') }}
</x-portal-layout>
