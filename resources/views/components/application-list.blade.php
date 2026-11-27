@props(['applications', 'manager' => false])
<div class="table-responsive">
    <table class="table align-middle">
        <thead><tr><th scope="col">Application</th>@if ($manager)<th scope="col">Applicant</th>@endif<th scope="col">Submitted</th><th scope="col">Status</th></tr></thead>
        <tbody>
            @forelse ($applications as $application)
                <tr>
                    <th scope="row"><a href="{{ route('applications.show', $application) }}">#{{ $application->id }}</a></th>
                    @if ($manager)<td>{{ $application->applicant->name }}</td>@endif
                    <td>{{ $application->created_at->timezone('Asia/Manila')->format('M j, Y') }}</td>
                    <td><span class="badge text-bg-light">{{ ucfirst($application->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="{{ $manager ? 4 : 3 }}">No applications to display.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $applications->links('pagination::bootstrap-5') }}
