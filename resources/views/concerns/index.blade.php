<x-portal-layout title="Maintenance and complaints">
    <section class="portal-panel p-4">
        <h1 class="h2">Maintenance and complaints</h1>
        @can('submit-concerns')
            <div class="d-flex flex-wrap gap-2 mb-4">
                @foreach (\App\Models\ResidentConcern::TYPES as $type => $label)
                    <a class="btn btn-primary" href="{{ route('concerns.create', ['type' => $type]) }}">{{ $label }}</a>
                @endforeach
            </div>
        @endcan
        <form method="get" class="d-flex flex-wrap align-items-end gap-2 mb-3">
            <label>Type
                <select name="type" class="form-select">
                    <option value="">All types</option>
                    @foreach (\App\Models\ResidentConcern::TYPES as $key => $label)
                        <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Status
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach (\App\Models\ResidentConcern::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn-outline-success">Filter</button>
        </form>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Subject</th><th>Type</th>@if ($manager)<th>Resident</th>@endif<th>Priority</th><th>Status</th><th>Updated</th></tr></thead>
                <tbody>
                @forelse ($concerns as $concern)
                    <tr>
                        <th scope="row"><a href="{{ route('concerns.show', $concern) }}">{{ $concern->subject }}</a></th>
                        <td>{{ \App\Models\ResidentConcern::TYPES[$concern->type] }}</td>
                        @if ($manager)<td>{{ $concern->resident->name }}</td>@endif
                        <td>{{ ucfirst($concern->priority) }}</td>
                        <td><x-student-record-status :status="$concern->status" :label="\App\Models\ResidentConcern::STATUSES[$concern->status]" /></td>
                        <td>{{ $concern->updated_at->timezone('Asia/Manila')->format('M j, Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $manager ? 6 : 5 }}">No concerns match these filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $concerns->links('pagination::bootstrap-5') }}
    </section>
</x-portal-layout>
