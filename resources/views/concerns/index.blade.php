@php
    $type = request('type');
    $separateResidentPage = ! $manager && in_array($type, ['maintenance', 'complaint'], true);
    $sectionTitle = $separateResidentPage ? ($type === 'maintenance' ? 'Maintenance requests' : 'Complaints') : match ($type) {
        'maintenance' => 'Maintenance operations',
        'complaint' => 'Resident complaints',
        default => 'Maintenance and complaints',
    };
@endphp

<x-portal-layout :title="$sectionTitle">
    @if ($separateResidentPage)
        <header class="mb-4">
            <h1>{{ $sectionTitle }}</h1>
            <p class="text-secondary mb-0">{{ $type === 'maintenance' ? 'Report a room issue and follow its repair status.' : 'Submit a concern and track the response from dormitory staff.' }}</p>
        </header>
        <section class="portal-panel p-4 mb-4">
            <h2 class="h5 mb-3">{{ $type === 'maintenance' ? 'My maintenance requests' : 'My complaints' }}</h2>
            <form method="get" class="d-flex flex-wrap align-items-end gap-2 mb-3">
                <input type="hidden" name="type" value="{{ $type }}">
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
            <x-resident-concern-table :concerns="$concerns" />
            {{ $concerns->links('pagination::bootstrap-5') }}
        </section>
        @can('submit-concerns')
            <section id="new-concern" class="portal-panel p-4 mb-4">
                <h2 class="h5 mb-3">{{ $type === 'maintenance' ? 'New maintenance request' : 'Submit a complaint' }}</h2>
                <x-resident-concern-form :type="$type" />
            </section>
        @endcan
        <section class="portal-panel p-4">
            <h2 class="h5">Request updates</h2>
            <p class="text-secondary">Open a request above to see its status history and any response from staff.</p>
            <a class="btn btn-outline-success" href="{{ route('notifications.index') }}">View notifications</a>
        </section>
    @else
    <section class="portal-panel p-4">
        <h1 class="h2">{{ $sectionTitle }}</h1>
        @if ($manager)
            <p class="text-secondary">Review resident requests, record staff responses, and track resolutions.</p>
        @endif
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
    @endif
</x-portal-layout>
