<x-portal-layout :title="$dormitory->name">
    <section class="portal-panel p-4 mb-4">
        <a href="{{ route('manage.dormitories.index') }}">All dormitories</a>
        <h1 class="h2 mt-2">{{ $dormitory->name }}</h1>
        @if ($dormitory->image_path)
            <img src="{{ route('manage.dormitories.image', $dormitory) }}" alt="Photo for {{ $dormitory->name }}" class="img-fluid rounded mb-3" width="320">
        @else
            <figure>
                <img src="{{ asset('images/housing-exterior-placeholder.png') }}" alt="Illustrative exterior of a fictional student residence" class="img-fluid rounded" width="320">
                <figcaption class="small text-secondary">Illustrative housing photo</figcaption>
            </figure>
        @endif
        <form method="post" action="{{ route('manage.dormitories.update', $dormitory) }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            <x-dormitory-fields :dormitory="$dormitory" />
            <button class="btn btn-primary mt-3">Save dormitory</button>
        </form>
    </section>
    <section class="portal-panel p-4 mb-4">
        <h2 class="h5">Add a room</h2>
        <form method="post" action="{{ route('manage.rooms.store', $dormitory) }}">
            @csrf
            <x-room-fields />
            <button class="btn btn-primary mt-3">Add room</button>
        </form>
    </section>
    @foreach ($rooms as $room)
        <section class="portal-panel p-4 mb-4">
            <h2 class="h5">Room {{ $room->number }}</h2>
            <form method="post" action="{{ route('manage.rooms.update', $room) }}" class="mb-4">
                @csrf
                @method('PATCH')
                <x-room-fields :room="$room" />
                <button class="btn btn-outline-success mt-3">Save room</button>
            </form>
            <h3 class="h6">Bed records</h3>
            @forelse ($room->beds as $bed)
                <form method="post" action="{{ route('manage.beds.update', $bed) }}" class="d-flex flex-wrap gap-2 align-items-end mb-2">
                    @csrf
                    @method('PATCH')
                    <label>Bed label<input class="form-control" name="label" value="{{ $bed->label }}" maxlength="60" required></label>
                    <label>Status
                        <select class="form-select" name="is_active">
                            <option value="1" @selected($bed->is_active)>Active</option>
                            <option value="0" @selected(! $bed->is_active)>Inactive</option>
                        </select>
                    </label>
                    <button class="btn btn-outline-success">Save bed</button>
                    @if ($bed->currentAssignment)
                        <span>Occupied by {{ $bed->currentAssignment->resident->name }}</span>
                    @endif
                </form>
            @empty
                <p>No beds configured.</p>
            @endforelse
            <form method="post" action="{{ route('manage.beds.store', $room) }}" class="d-flex gap-2 align-items-end mt-3">
                @csrf
                <label>New bed label<input class="form-control" name="label" maxlength="60" required></label>
                <button class="btn btn-primary">Add bed</button>
            </form>
        </section>
    @endforeach
    {{ $rooms->links('pagination::bootstrap-5') }}
</x-portal-layout>
