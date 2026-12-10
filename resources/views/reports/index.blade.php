<x-portal-layout title="Reports">
    <header class="mb-4">
        <h1>Dormitory report center</h1>
        <p class="text-secondary mb-0">Preview current records and download PDF or Excel reports with the applied filters.</p>
    </header>
    <div class="row g-3 align-items-start">
        <section class="col-xl-4 order-xl-2">
                <div class="portal-panel p-4">
                <h2 class="h5">Export configuration</h2>
                <form method="get" action="{{ route('manage.reports.index') }}" class="row g-3">
                <label class="col-md-6 col-xl-12">Report
                    <select name="type" class="form-select">
                        @foreach ($types as $key => $name)
                            <option value="{{ $key }}" @selected($type === $key)>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="col-md-6 col-xl-12">Dormitory
                    <select name="dormitory_id" class="form-select">
                        <option value="">All dormitories</option>
                        @foreach ($halls as $option)
                            <option value="{{ $option->id }}" @selected($hall?->id === $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="col-md-6 col-xl-12">From date<input type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}"></label>
                <label class="col-md-6 col-xl-12">To date<input type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}"></label>
                <div class="d-flex flex-wrap gap-2"><button class="btn btn-primary">Show report</button>
                    <a class="btn btn-outline-success" href="{{ route('manage.reports.index', [...$filters, 'format' => 'pdf']) }}">Download PDF</a>
                    <a class="btn btn-outline-success" href="{{ route('manage.reports.index', [...$filters, 'format' => 'xlsx']) }}">Download Excel</a>
                </div>
                </form>
            </div>
        </section>
        <section class="col-xl-8 order-xl-1">
                <div class="portal-panel p-4">
                <h2 class="h5">{{ $title }} · Preview</h2>
                @if ($type === 'occupancy')<p>Current occupancy as of this request. Date filters apply to records in the other reports.</p>@endif
                @if ($hall && in_array($type, ['applications', 'application_statistics']))<p>Dormitory filtering includes applications linked to a recorded assignment at the selected hall.</p>@endif
                @if (count($rows) > 250)<p>Showing the first 250 rows. Downloads include all {{ count($rows) }} matching rows.</p>@endif
                <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr>@foreach ($columns as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead>
                    <tbody>
                        @forelse (array_slice($rows, 0, 250) as $row)
                            <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
                        @empty
                            <tr><td colspan="{{ count($columns) }}">No records match the current filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            </div>
        </section>
    </div>
</x-portal-layout>
