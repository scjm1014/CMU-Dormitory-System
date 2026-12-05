<x-portal-layout title="Room and bed">
    <header class="mb-4">
        <h1>Your room &amp; bed</h1>
        <p class="text-secondary mb-0">View your assignment and check dormitory move-in notices.</p>
    </header>

    <section class="portal-panel p-4 mb-4">
        <h2 class="h5">Room assignment</h2>
        @if ($assignment)
            <x-resident-room-summary :assignment="$assignment" />
            <a class="btn btn-outline-success" href="#move-in-information">View move-in information</a>
        @else
            <p class="mb-0">You have no active room assignment.</p>
        @endif
    </section>

    @if ($assignment)
        <section class="portal-panel p-4 mb-4">
            <h2 class="h5">Assignment details</h2>
            <div class="table-responsive mb-3">
                <table class="table">
                    <thead><tr><th scope="col">Detail</th><th scope="col">Your assignment</th></tr></thead>
                    <tbody>
                        <tr><th scope="row">Dormitory</th><td>{{ $assignment->bed->room->dormitory->name }}</td></tr>
                        <tr><th scope="row">Room</th><td>{{ $assignment->bed->room->number }}</td></tr>
                        <tr><th scope="row">Bed</th><td>{{ $assignment->bed->label }}</td></tr>
                        <tr><th scope="row">Room capacity</th><td>{{ $assignment->bed->room->capacity }} people · {{ $roommates->count() + 1 }} assigned</td></tr>
                    </tbody>
                </table>
            </div>
            <h3 class="h6">Roommates</h3>
            <ul class="mb-0">
                @forelse ($roommates as $roommate)
                    <li>{{ $roommate->resident->name }}</li>
                @empty
                    <li>No other residents are assigned to this room yet.</li>
                @endforelse
            </ul>
        </section>
    @endif

    <section id="move-in-information" class="portal-panel p-4">
        <h2 class="h5">Move-in information</h2>
        <p class="text-secondary">Check Announcements for move-in dates, orientation, and instructions from dormitory staff.</p>
        <a class="btn btn-outline-success" href="{{ route('announcements.index') }}">Read announcements</a>
    </section>
</x-portal-layout>
