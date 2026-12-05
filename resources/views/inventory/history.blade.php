<x-portal-layout title="Assignment history">
    <section class="portal-panel p-4">
        <a href="{{ route('manage.assignments.index') }}">Back to bed assignments</a>
        <h1 class="h2 mt-2">Resident assignment records</h1>
        <p class="text-secondary">Review active and ended assignments. Occupancy is based on active bed assignments.</p>
        <a class="btn btn-outline-success mb-3" href="{{ route('manage.reports.index', ['type' => 'residents']) }}">Open resident report</a>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Student</th><th>Room and bed</th><th>Assigned</th><th>Ended</th></tr></thead>
                <tbody>
                @forelse ($assignments as $assignment)
                    <tr>
                        <td>{{ $assignment->resident->name }}</td>
                        <td>{{ $assignment->bed->room->dormitory->name }} · {{ $assignment->bed->room->number }} / {{ $assignment->bed->label }}</td>
                        <td>{{ $assignment->created_at->timezone('Asia/Manila')->format('M j, Y') }}</td>
                        <td>{{ $assignment->ended_at?->timezone('Asia/Manila')->format('M j, Y') ?? 'Active' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">No assignments yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $assignments->links('pagination::bootstrap-5') }}
    </section>
</x-portal-layout>
