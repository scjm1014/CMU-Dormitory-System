@props(['status' => null, 'assigned' => false])

@php
    $steps = ['Submitted', 'Decision', 'Room assignment'];
    $current = $assigned ? 3 : match ($status) {
        'approved', 'rejected' => 2,
        'submitted', 'under_review' => 1,
        default => 0,
    };
@endphp

<ol class="student-application-progress list-unstyled mb-3">
    @foreach ($steps as $step)
        <li @class(['complete' => $loop->iteration < $current || ($assigned && $loop->iteration === $current), 'current' => $loop->iteration === $current]) @if ($loop->iteration === $current) aria-current="step" @endif>
            {{ $loop->iteration }}. {{ $step }}
        </li>
    @endforeach
</ol>
