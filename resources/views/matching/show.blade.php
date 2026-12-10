<x-portal-layout title="Roommate recommendations">
    <section class="portal-panel p-4 mb-4">
        <a href="{{ route('manage.matching.index') }}">All matching runs</a>
        <h1 class="h2 mt-2">Roommate recommendations</h1>
        <p>{{ $run->dormitory->name }} · Run #{{ $run->id }}</p>
        @switch($result['status'])
            @case('stable')
                <p>{{ count($result['pairs']) }} stable candidate pairs. This run compares preferences; available beds and room policies still need manager review.</p>
                @break
            @case('search_limit')
                <p>The solver reached its search limit. The stability of this group remains unresolved.</p>
                @break
            @default
                <p>No weakly stable matching exists for the stored preference lists.</p>
        @endswitch
        @if ($result['unmatched'])
            <h2 class="h6">Unmatched or unresolved applicants</h2>
            <ul>
                @foreach ($result['unmatched'] as $studentId)
                    <li>{{ $users[$studentId]->name }}</li>
                @endforeach
            </ul>
        @endif
        <a class="btn btn-outline-success" href="{{ route('manage.assignments.index', ['dormitory_id' => $run->dormitory_id]) }}">Review available beds</a>
    </section>
    @foreach ($pairs as $pair)
        <section class="portal-panel p-4 mb-4">
            <p><x-status-badge variant="success" class="rounded-pill">Stable candidate pair</x-status-badge></p>
            <x-roommate-comparison :pair="$pair" />
            @include('matching.review', ['pair' => $pair])
        </section>
    @endforeach
    <section class="portal-panel p-4 mb-4">
        <h2 class="h5">Compare two applicants</h2>
        <form method="get" class="row g-2 align-items-end mb-3">
            @foreach (['left' => 'First applicant', 'right' => 'Second applicant'] as $side => $label)
                <label class="col-md-5">{{ $label }}
                    <select name="{{ $side }}" class="form-select" required>
                        <option value="">Select applicant</option>
                        @foreach ($users->sortBy('name') as $user)
                            <option value="{{ $user->id }}" @selected((int) request($side) === $user->id)>{{ $user->name }} (#{{ $user->id }})</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <div class="col-md-2"><button class="btn btn-primary">Compare</button></div>
        </form>
        @if ($comparison)
            <x-roommate-comparison :pair="$comparison" />
            @include('matching.review', ['pair' => $comparison])
        @endif
    </section>
    <section class="portal-panel p-4">
        <h2 class="h5">Ranked candidates</h2>
        <p class="small text-secondary">Ranks reflect questionnaire preferences and their importance. Managers review the explanations before assigning beds.</p>
        @foreach ($result['ranks'] as $studentId => $ranking)
            <details class="border-top py-2">
                <summary>{{ $users[$studentId]->name }}</summary>
                <ul>
                    @forelse ($ranking as $candidate => $rank)
                        <li>Rank {{ $rank }} · {{ $users[$candidate]->name }}</li>
                    @empty
                        <li>No mutually acceptable candidates in this run.</li>
                    @endforelse
                </ul>
            </details>
        @endforeach
    </section>
</x-portal-layout>
