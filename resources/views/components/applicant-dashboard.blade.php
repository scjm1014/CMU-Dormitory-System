@props(['user', 'application'])

@php
    $applicationUrl = $application ? route('applications.show', $application) : route('applications.create');
    $nextStep = match ($application?->status) {
        'submitted' => 'Dormitory staff will review your application. Check tracking or Notifications for the decision.',
        'approved' => 'Your application is approved. Wait for dormitory staff to finalize your room and bed assignment.',
        'rejected' => 'Check your application history for the decision and any remarks from dormitory staff.',
        default => 'Enter your student information and complete the roommate questionnaire to apply for housing.',
    };
@endphp

<header class="mb-4">
    <h1>Welcome, {{ $user->name }}</h1>
    <p class="text-secondary mb-0">Submit your application and follow its progress.</p>
</header>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <section class="portal-panel p-4 h-100">
            <h2 class="small text-secondary">Application status</h2>
            <p class="student-portal-value mb-2">{{ $application ? ucfirst(str_replace('_', ' ', $application->status)) : 'Not started' }}</p>
            @if ($application)
                <p class="small text-secondary mb-0">Submitted {{ $application->created_at->timezone('Asia/Manila')->format('M j, Y') }}</p>
            @endif
        </section>
    </div>
    <div class="col-md-4">
        <section class="portal-panel p-4 h-100">
            <h2 class="small text-secondary">Preferred dormitory</h2>
            <p class="student-portal-value mb-0">{{ $application?->answers['hall'] ?? 'No preference recorded' }}</p>
        </section>
    </div>
    <div class="col-md-4">
        <section class="portal-panel p-4 h-100">
            <h2 class="small text-secondary">Questionnaire</h2>
            <p class="student-portal-value mb-2">{{ $application ? 'Submitted' : 'To be completed' }}</p>
            @if ($application)
                <a class="small" href="{{ $applicationUrl }}#submitted-questionnaire">View submitted responses</a>
            @endif
        </section>
    </div>
</div>

<section class="portal-panel p-4 mb-4">
    <h2 class="h5 mb-3">Application progress</h2>
    <x-student-application-progress :status="$application?->status" />
    <p class="alert alert-info mb-0">{{ $nextStep }}</p>
</section>

<section class="portal-panel p-4 mb-4">
    <h2 class="h5">Your next step</h2>
    @if ($application)
        <p><x-student-record-status :status="$application->status" /></p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-success" href="{{ $applicationUrl }}#submitted-answers">View submitted application</a>
            <a class="btn btn-primary" href="{{ $applicationUrl }}#application-history">Track application</a>
            @if ($application->status === \App\Models\DormitoryApplication::REJECTED)
                <a class="btn btn-outline-success" href="{{ route('applications.create') }}">Start a new application</a>
            @endif
        </div>
    @else
        <a class="btn btn-primary" href="{{ $applicationUrl }}">Start an application</a>
    @endif
</section>

@if ($application)
    <section class="portal-panel p-4">
        <h2 class="h5">Latest application update</h2>
        <p class="fw-semibold mb-2">Application #{{ $application->id }} · {{ ucfirst(str_replace('_', ' ', $application->status)) }}</p>
        <time class="small text-secondary">{{ $application->updated_at->timezone('Asia/Manila')->format('M j, Y') }}</time>
    </section>
@endif
