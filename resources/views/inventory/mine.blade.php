<x-portal-layout title="My room">
    <section class="portal-panel p-4">
        <h1 class="h2">Room assignment</h1>
        @if ($assignment)
            <p class="student-portal-value mb-2">{{ $assignment->bed->room->dormitory->name }} · Room {{ $assignment->bed->room->number }} · {{ $assignment->bed->label }}</p>
            <p><x-student-record-status status="assigned" /></p>
            <figure>
                <img src="{{ asset('images/housing-room-placeholder.png') }}" alt="Illustrative room with two beds" class="img-fluid rounded" width="320">
                <figcaption class="small text-secondary">Illustrative room photo</figcaption>
            </figure>
            <dl>
                <dt>Dormitory</dt><dd>{{ $assignment->bed->room->dormitory->name }}</dd>
                <dt>Room</dt><dd>{{ $assignment->bed->room->number }}</dd>
                <dt>Bed</dt><dd>{{ $assignment->bed->label }}</dd>
            </dl>
            <h2 class="h5">Roommates</h2>
            <ul>
                @forelse ($roommates as $roommate)
                    <li>{{ $roommate->resident->name }}</li>
                @empty
                    <li>No other residents are assigned to this room yet.</li>
                @endforelse
            </ul>
        @else
            <p>You have no active room assignment.</p>
        @endif
    </section>
</x-portal-layout>
