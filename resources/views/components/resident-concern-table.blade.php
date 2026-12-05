@props(['concerns'])

<div class="table-responsive">
    <table class="table align-middle">
        <thead><tr><th scope="col">Request</th><th scope="col">Category</th><th scope="col">Status</th><th scope="col">Updated</th></tr></thead>
        <tbody>
            @forelse ($concerns as $concern)
                <tr>
                    <th scope="row"><a href="{{ route('concerns.show', $concern) }}">{{ $concern->subject }}</a><small class="d-block text-secondary fw-normal">Request #{{ $concern->id }}</small></th>
                    <td>{{ $concern->category }}</td>
                    <td><x-student-record-status :status="$concern->status" :label="\App\Models\ResidentConcern::STATUSES[$concern->status]" /></td>
                    <td>{{ $concern->updated_at->timezone('Asia/Manila')->format('M j, Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No requests to display.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
