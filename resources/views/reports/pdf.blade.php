<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body { color: #17251b; font-family: DejaVu Sans, sans-serif; font-size: 10pt; }
        h1 { color: #014900; margin-bottom: 6px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #014900; color: #fff; }
        th, td { border: 1px solid #c9d2c5; padding: 6px; text-align: left; word-wrap: break-word; }
        tr:nth-child(even) td { background: #f3f7f2; }
    </style>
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
