@props(['assignment', 'application'])

@php
    $answers = $application?->answers ?? [];
    $details = [
        'Student number' => $answers['student_number'] ?? null,
        'Academic program' => $answers['program'] ?? null,
        'Year level' => $answers['year_level'] ?? null,
        'Account email' => auth()->user()->email,
        'Contact number' => $answers['phone'] ?? null,
        'Emergency contact' => $answers['emergency_name'] ?? null,
        'Emergency contact number' => $answers['emergency_phone'] ?? null,
    ];
@endphp

<section class="portal-panel p-4 mb-4">
    <h2 class="h5">Student profile</h2>
    <p class="fw-semibold">{{ auth()->user()->name }}</p>
    <x-status-badge variant="success" class="rounded-pill">Account active</x-status-badge>
</section>

<section class="portal-panel p-4 mb-4">
    <h2 class="h5">Contact and student information</h2>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th scope="col">Detail</th><th scope="col">Student record</th></tr></thead>
            <tbody>
                @foreach ($details as $label => $value)
                    @if (is_scalar($value) && filled($value))
                        <tr><th scope="row">{{ $label }}</th><td>{{ $value }}</td></tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<section class="portal-panel p-4 mb-4">
    <h2 class="h5">Assigned residence</h2>
    @if ($assignment)
        <x-resident-room-summary :assignment="$assignment" />
    @else
        <p class="text-secondary">There is no current assignment on your account.</p>
    @endif
    <a class="btn btn-outline-success" href="{{ route('assignments.mine') }}">View assignment</a>
</section>

<section class="portal-panel p-4 mb-4">
    <h2 class="h5">Application history</h2>
    @if ($application)
        <x-student-application-progress :status="$application->status" :assigned="(bool) $assignment" />
        <ul class="list-unstyled">
            @foreach ($application->history as $change)
                <li class="mb-2">
                    <time class="text-secondary small">{{ $change->created_at->timezone('Asia/Manila')->format('M j, Y') }}</time>
                    <x-student-record-status :status="$change->status" />
                </li>
            @endforeach
        </ul>
    @endif
    <a class="btn btn-outline-success" href="{{ route('applications.index') }}">View applications</a>
</section>
