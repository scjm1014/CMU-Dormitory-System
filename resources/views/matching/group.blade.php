<x-portal-layout title="Compare a proposed room group">
    <section class="portal-panel p-4 mb-4">
        <a href="{{ route('manage.assignments.index', ['dormitory_id' => $room->dormitory_id]) }}">Back to bed assignments</a>
        <h1 class="h2 mt-2">Compare a proposed room group</h1>
        <p>{{ $room->dormitory->name }} · Room {{ $room->number }} · {{ $available }} available beds</p>
        <p>Review the living preferences of each pair before considering their voluntary background. This comparison helps with placement decisions and does not evaluate group stability.</p>
        @if ($current->isNotEmpty())
            <p>Current occupants · {{ $current->pluck('name')->implode(', ') }}</p>
        @endif
        @if ($available)
            <form method="get">
                <label for="group-students" class="form-label">Choose students for the available beds</label>
                <select id="group-students" class="form-select mb-3" multiple size="6" name="students[]">
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}" @selected(in_array($student->id, $selected))>{{ $student->name }} (#{{ $student->id }})</option>
                    @endforeach
                </select>
                <button class="btn btn-primary">Compare room group</button>
            </form>
        @endif
    </section>
    @foreach ($pairs as $pair)
        <section class="portal-panel p-4 mb-3">
            <x-roommate-comparison :pair="$pair" />
        </section>
    @endforeach
</x-portal-layout>
