<x-portal-layout title="Bed assignments">
    <header class="mb-4">
        <h1>Room and bed assignments</h1>
        <p class="text-secondary mb-0">Review availability and finalize one bed assignment at a time.</p>
    </header>
    <section class="portal-panel p-4 mb-4">
        <h2 class="h5">Available inventory</h2>
        <p>Provisional workflow. Eligible accounts are active residents and applicants with approved applications. Managers verify CMU placement requirements before finalizing.</p>
        <a href="{{ route('manage.assignments.history') }}">View assignment history</a>
        <form class="d-flex flex-wrap gap-2 align-items-end mt-3" method="get">
            <label>Dormitory
                <select class="form-select" name="dormitory_id">
                    <option value="">All active dormitories</option>
                    @foreach ($dormitories as $dormitory)
                        <option value="{{ $dormitory->id }}" @selected($dormitory->id === $dormitoryId)>{{ $dormitory->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn-outline-success">Filter</button>
        </form>
    </section>
    @forelse ($rooms as $room)
        <section class="portal-panel p-4 mb-3">
            <h2 class="h5">{{ $room->dormitory->name }} · Room {{ $room->number }}</h2>
            <p class="text-secondary">Room capacity {{ $room->capacity }}</p>
            @if ($room->dormitory->assignment_guidance)
                <p class="border-start border-3 ps-2">{{ $room->dormitory->assignment_guidance }}</p>
            @endif
            <a href="{{ route('manage.assignments.compare', $room) }}">Compare a proposed group for this room</a>
            @forelse ($room->beds->where('is_active', true) as $bed)
                <div class="border rounded-3 p-3 mt-3">
                    <h3 class="h6">{{ $bed->label }}</h3>
                    @if ($bed->currentAssignment)
                        <form method="post" action="{{ route('manage.assignments.release', $bed->currentAssignment) }}" class="d-flex flex-wrap align-items-center gap-3">
                            @csrf
                            @method('PATCH')
                            <span>Assigned to {{ $bed->currentAssignment->resident->name }}</span>
                            <button class="btn btn-outline-danger btn-sm">End assignment</button>
                        </form>
                    @elseif ($eligible->isNotEmpty())
                        <form method="post" action="{{ route('manage.assignments.store') }}" class="row g-2 align-items-end">
                            @csrf
                            <input type="hidden" name="bed_id" value="{{ $bed->id }}">
                            <label class="col-lg-4">Available · Select a student
                                <select class="form-select" name="user_id" required>
                                    <option value="">Select student</option>
                                    @foreach ($eligible as $student)
                                        <option value="{{ $student->id }}">{{ $student->name }} (#{{ $student->id }})</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="col-lg-5">Assignment notes
                                <input class="form-control" name="remarks" maxlength="1500">
                            </label>
                            <div class="col-lg-3"><button class="btn btn-primary">Finalize assignment</button></div>
                        </form>
                    @else
                        <p class="mb-0">Available. There are no eligible students awaiting a bed.</p>
                    @endif
                </div>
            @empty
                <p>No active beds in this room.</p>
            @endforelse
        </section>
    @empty
        <p>No active rooms match this filter.</p>
    @endforelse
    {{ $rooms->links('pagination::bootstrap-5') }}
</x-portal-layout>
