@props(['pair'])
<h3 class="h5">{{ $pair['left']->name }} and {{ $pair['right']->name }}</h3>
@if ($pair['criteria'])
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead><tr><th>Living preference</th><th>{{ $pair['left']->name }}</th><th>{{ $pair['right']->name }}</th><th>Comparison</th></tr></thead>
            <tbody>
            @foreach ($pair['criteria'] as $criterion)
                <tr>
                    <th scope="row">{{ $criterion['label'] }}</th>
                    <td>{{ $criterion['left'] }} <small class="d-block text-secondary">Importance {{ $criterion['left_importance'] }}</small></td>
                    <td>{{ $criterion['right'] }} <small class="d-block text-secondary">Importance {{ $criterion['right_importance'] }}</small></td>
                    <td>
                        @if ($criterion['conflict'])
                            <x-status-badge variant="warning">Important conflict</x-status-badge>
                        @elseif ($criterion['distance'] === 0 && $criterion['reverse_distance'] === 0)
                            Aligned
                        @else
                            Different
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@else
    <p>Full questionnaire comparison is unavailable for this pair.</p>
@endif
@if (config('dormitory.diversity_enabled'))
    <h4 class="h6">Voluntary background overview</h4>
    @if ($pair['diversity'])
        <ul>
            @foreach ($pair['diversity']['fields'] as $field)
                <li>{{ $field['label'] }} · {{ $field['different'] ? 'Different' : 'Shared' }} ({{ $field['left'] }} / {{ $field['right'] }})</li>
            @endforeach
            @if ($pair['diversity']['shared_interests'])
                <li>Shared interests · {{ implode(', ', $pair['diversity']['shared_interests']) }}</li>
            @endif
            @if ($pair['diversity']['left_interests'])
                <li>Other interests shared by {{ $pair['left']->name }} · {{ implode(', ', $pair['diversity']['left_interests']) }}</li>
            @endif
            @if ($pair['diversity']['right_interests'])
                <li>Other interests shared by {{ $pair['right']->name }} · {{ implode(', ', $pair['diversity']['right_interests']) }}</li>
            @endif
            @if (collect($pair['diversity']['fields'])->contains('different', true) || $pair['diversity']['left_interests'] || $pair['diversity']['right_interests'])
                <li>The shared information suggests opportunities to exchange experiences or explore different activities.</li>
            @endif
        </ul>
    @else
        <p>Both students need to share optional background information for a comparison.</p>
    @endif
@endif
