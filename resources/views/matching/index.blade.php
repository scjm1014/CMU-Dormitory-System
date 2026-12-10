<x-portal-layout title="Roommate matching">
    <header class="mb-4">
        <h1>Preference alignment recommendations</h1>
        <p class="text-secondary mb-0">Generate and review explainable roommate recommendations for approved applicants.</p>
    </header>
    <section class="portal-panel p-4 mb-4">
        <h2 class="h5">Generate recommendations</h2>
        <p>Generate Personalized-SRTI recommendations from approved applicants with completed questionnaires. Finalize placements from Bed assignments after reviewing eligibility and availability.</p>
        <form method="post" action="{{ route('manage.matching.store') }}" class="d-flex flex-wrap align-items-end gap-2">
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
        <div class="table-responsive mb-3">
            <table class="table align-middle">
                <thead><tr><th scope="col">Run</th><th scope="col">Dormitory</th><th scope="col">Generated</th></tr></thead>
                <tbody>
                    @forelse ($runs as $run)
                        <tr>
                            <th scope="row"><a href="{{ route('manage.matching.show', $run) }}">Run #{{ $run->id }}</a></th>
                            <td>{{ $run->dormitory->name }}</td>
                            <td>{{ $run->created_at->timezone('Asia/Manila')->format('M j, Y g:i A') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">No matching runs yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $runs->links('pagination::bootstrap-5') }}
    </section>
</x-portal-layout>
