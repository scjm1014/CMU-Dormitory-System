<x-portal-layout title="Roommate matching">
    <section class="portal-panel p-4 mb-4">
        <h1 class="h2">Roommate matching</h1>
        <p>Generate Personalized-SRTI recommendations from approved applicants with completed questionnaires. Finalize placements from Bed assignments after reviewing eligibility and availability.</p>
        <form method="post" action="{{ route('manage.matching.store') }}" class="d-flex align-items-end gap-2">
            @csrf
            <label>Dormitory to consider
                <select name="dormitory_id" class="form-select" required>
                    <option value="">Select a dormitory</option>
                    @foreach ($halls as $hall)
                        <option value="{{ $hall->id }}">{{ $hall->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn-primary">Generate recommendations</button>
        </form>
    </section>
    <section class="portal-panel p-4">
        <h2 class="h5">Past runs</h2>
        <ul>
            @forelse ($runs as $run)
                <li><a href="{{ route('manage.matching.show', $run) }}">{{ $run->dormitory->name }} · Run #{{ $run->id }}</a> · {{ $run->created_at->timezone('Asia/Manila')->format('M j, Y g:i A') }}</li>
            @empty
                <li>No matching runs yet.</li>
            @endforelse
        </ul>
        {{ $runs->links('pagination::bootstrap-5') }}
    </section>
</x-portal-layout>
