<x-portal-layout title="Dashboard">
    <header class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div>
            <h1>Dormitory operations overview</h1>
            <p class="text-secondary mb-0">Current records as of {{ now('Asia/Manila')->format('M j, Y, g:i A') }} Philippine time.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('manage.reports.index', array_filter(['type' => 'occupancy', 'dormitory_id' => $selected])) }}">Open reports &amp; exports</a>
    </header>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-4">
        @foreach (['Application records' => $applicationCounts->sum(), 'Approved applications' => $applicationCounts['approved'] ?? 0, 'Occupied beds' => $occupied, 'Available beds' => $available] as $label => $total)
            <div class="col">
                <section class="portal-panel p-4 h-100">
                    <h2 class="small text-secondary">{{ $label }}</h2>
                    <p class="student-portal-value mb-0">{{ number_format($total) }}</p>
                </section>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-6">
            <section class="portal-panel p-4 h-100">
                <h2 class="h5">Application review</h2>
                <p class="small text-secondary">All dormitories</p>
                <div class="table-responsive mb-3">
                    <table class="table">
                        <thead><tr><th scope="col">Status</th><th scope="col">Applications</th></tr></thead>
                        <tbody>
                            @foreach (['submitted' => 'Pending review', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
                                <tr><th scope="row">{{ $label }}</th><td>{{ number_format($applicationCounts[$key] ?? 0) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <a class="btn btn-outline-success" href="{{ route('manage.applications.index', ['status' => 'submitted']) }}">Review applications</a>
            </section>
        </div>
        <div class="col-xl-6">
            <section class="portal-panel p-4 h-100">
                <h2 class="h5">Occupancy overview</h2>
                <form method="get" class="d-flex flex-wrap gap-2 align-items-end mb-3">
                    <label class="small">Dormitory
                        <select name="dormitory_id" class="form-select">
                            <option value="">All dormitories</option>
                            @foreach ($dormitories as $dormitory)
                                <option value="{{ $dormitory->id }}" @selected($dormitory->id === $selected)>{{ $dormitory->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="btn btn-outline-success">Apply</button>
                </form>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th scope="col">Measure</th><th scope="col">Current total</th></tr></thead>
                        <tbody>
                            @foreach (['Active dormitories' => $hallCount, 'Active rooms' => $roomCount, 'Active bed capacity' => $capacity, 'Occupied beds' => $occupied, 'Available beds' => $available, 'Occupancy rate' => $rate.'%'] as $label => $total)
                                <tr><th scope="row">{{ $label }}</th><td>{{ $total }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6 col-xl-4">
            <section class="portal-panel p-4 h-100">
                <h2 class="h5">Payment overview</h2>
                <dl>
                    @foreach ($paymentCounts as $label => $total)
                        <div class="d-flex justify-content-between gap-2"><dt>{{ $label }}</dt><dd>{{ $total }}</dd></div>
                    @endforeach
                </dl>
                <a href="{{ route('bills.index') }}">View bills and payments</a>
            </section>
        </div>
        <div class="col-md-6 col-xl-4">
            <section class="portal-panel p-4 h-100">
                <h2 class="h5">Maintenance and complaints</h2>
                <dl>
                    @foreach ($concernCounts as $label => $total)
                        <div class="d-flex justify-content-between gap-2"><dt>{{ $label }}</dt><dd>{{ $total }}</dd></div>
                    @endforeach
                </dl>
                <a href="{{ route('concerns.index') }}">View service requests</a>
            </section>
        </div>
        <div class="col-md-6 col-xl-4">
            <section class="portal-panel p-4 h-100">
                <h2 class="h5">Recent active assignments</h2>
                <ul class="list-unstyled mb-3">
                    @forelse ($recent as $assignment)
                        <li class="mb-2 small">{{ $assignment->resident->name }} · {{ $assignment->bed->room->dormitory->name }}, {{ $assignment->bed->room->number }} / {{ $assignment->bed->label }}</li>
                    @empty
                        <li>No active assignments in this view.</li>
                    @endforelse
                </ul>
                <a href="{{ route('manage.assignments.history') }}">View assignment history</a>
            </section>
        </div>
    </div>
</x-portal-layout>
