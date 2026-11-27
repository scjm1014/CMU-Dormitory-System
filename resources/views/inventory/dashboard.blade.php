<x-portal-layout title="Manager dashboard">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <h1 class="h2 mb-0">Manager dashboard</h1>
        <form method="get" class="d-flex gap-2 align-items-end">
            <label class="small">Occupancy by dormitory
                <select name="dormitory_id" class="form-select">
                    <option value="">All dormitories</option>
                    @foreach ($dormitories as $dormitory)
                        <option value="{{ $dormitory->id }}" @selected($dormitory->id === $selected)>{{ $dormitory->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn-outline-success">Apply</button>
        </form>
    </div>
    <div class="row g-3 mb-4">
        @foreach (['Active dormitories' => $hallCount, 'Active rooms' => $roomCount, 'Active bed capacity' => $capacity, 'Occupied beds' => $occupied, 'Available beds' => $available, 'Occupancy rate' => $rate.'%'] as $label => $total)
            <div class="col-sm-6 col-xl-4">
                <div class="portal-panel p-3 h-100">
                    <p class="text-secondary mb-1">{{ $label }}</p>
                    <p class="h3 mb-0">{{ $total }}</p>
                </div>
            </div>
        @endforeach
    </div>
    <div class="row g-3">
        <div class="col-xl-7">
            <section class="portal-panel p-4 h-100">
                <h2 class="h5">Bed occupancy</h2>
                <div class="progress mb-3" role="progressbar" aria-label="Occupied beds" aria-valuenow="{{ $rate }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-success" style="width: {{ $rate }}%"></div>
                </div>
                <h3 class="h6">Recent active assignments</h3>
                <ul class="mb-0">
                    @forelse ($recent as $assignment)
                        <li>{{ $assignment->resident->name }} · {{ $assignment->bed->room->dormitory->name }}, {{ $assignment->bed->room->number }} / {{ $assignment->bed->label }}</li>
                    @empty
                        <li>No active assignments in this view.</li>
                    @endforelse
                </ul>
            </section>
        </div>
        <div class="col-xl-5">
            <section class="portal-panel p-4 h-100">
                <h2 class="h5">Applications across all dormitories</h2>
                <dl class="mb-0">
                    @foreach (['submitted' => 'Pending review', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
                        <dt>{{ $label }}</dt><dd>{{ $applicationCounts[$key] ?? 0 }}</dd>
                    @endforeach
                </dl>
            </section>
        </div>
    </div>
    <div class="row g-3 mt-1">
        <div class="col-md-6">
            <section class="portal-panel p-4 h-100">
                <h2 class="h5">Billing and payments</h2>
                <dl class="mb-0">
                    @foreach ($paymentCounts as $label => $total)
                        <dt>{{ $label }}</dt><dd>{{ $total }}</dd>
                    @endforeach
                </dl>
            </section>
        </div>
        <div class="col-md-6">
            <section class="portal-panel p-4 h-100">
                <h2 class="h5">Maintenance and complaints</h2>
                <dl class="mb-0">
                    @foreach ($concernCounts as $label => $total)
                        <dt>{{ $label }}</dt><dd>{{ $total }}</dd>
                    @endforeach
                </dl>
            </section>
        </div>
    </div>
</x-portal-layout>
