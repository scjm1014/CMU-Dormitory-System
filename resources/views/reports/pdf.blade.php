<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>{!! file_get_contents(resource_path('css/report-pdf.css')) !!}</style>
</head>
<body>
    <p>Central Mindanao University · Dormitory Services</p>
    <h1>{{ $title }}</h1>
    <p>{{ $hall?->name ?? 'All dormitories' }} · Generated {{ now('Asia/Manila')->format('M j, Y g:i A') }} Philippine time</p>
    @if ($type !== 'occupancy' && (isset($filters['from']) || isset($filters['to'])))
        <p>Dates {{ $filters['from'] ?? 'Any start' }} to {{ $filters['to'] ?? 'Any end' }}</p>
    @endif
    <table>
        <thead><tr>@foreach ($columns as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($columns) }}">No records match the current filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
