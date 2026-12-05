<x-portal-layout title="Dashboard">
    @if ($user->role === \App\Models\User::APPLICANT)
        <x-applicant-dashboard :user="$user" :application="$application" />
    @else
        <header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="mb-2">Welcome, {{ $user->name }}</h1>
                <p class="text-secondary mb-0">Track your dormitory application and access student services.</p>
            </div>
            @if ($application)
                <a class="btn btn-primary" href="{{ route('applications.show', $application) }}">View application</a>
            @elseif ($user->role === \App\Models\User::APPLICANT)
                <a class="btn btn-primary" href="{{ route('applications.create') }}">Start an application</a>
            @endif
        </header>

        <p class="mb-4"><x-status-badge :variant="$user->role === \App\Models\User::RESIDENT ? 'success' : 'warning'" class="rounded-pill">{{ ucfirst($user->role) }} view</x-status-badge></p>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <section class="portal-panel p-4 h-100">
                    <h2 class="small text-secondary">Application status</h2>
                    <p class="student-portal-value mb-2">{{ $application ? ucfirst(str_replace('_', ' ', $application->status)) : 'Not started' }}</p>
                    @if ($application)
                        <p class="small text-secondary mb-0">Application #{{ $application->id }} · {{ $application->created_at->timezone('Asia/Manila')->format('M j, Y') }}</p>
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
                    <h2 class="small text-secondary">Billing &amp; payments</h2>
                    <p class="mb-0"><a href="{{ route('bills.index') }}">View balances and payment status</a></p>
                </section>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-xl-8 d-grid gap-3">
                <section class="portal-panel p-4">
                    <h2 class="h5 mb-3">Application progress</h2>
                    <x-student-application-progress :status="$application?->status" :assigned="(bool) $assignment" />
                    @if ($application)
                        <div class="alert alert-info mb-0">
                            <x-student-record-status :status="$application->status" />
                            <a class="alert-link ms-1" href="{{ route('applications.show', $application) }}">View requirements and status history</a>
                        </div>
                    @elseif ($user->role === \App\Models\User::APPLICANT)
                        <p class="text-secondary mb-0">Complete an application and the roommate preference questionnaire to apply for housing.</p>
                    @else
                        <p class="text-secondary mb-0">There are no applications linked to your account.</p>
                    @endif
                </section>

                @if ($user->role === \App\Models\User::RESIDENT)
                    <section class="portal-panel p-4">
                        <h2 class="h5">Room assignment</h2>
                        @if ($assignment)
                            <p class="student-portal-value">{{ $assignment->bed->room->dormitory->name }} · Room {{ $assignment->bed->room->number }} · {{ $assignment->bed->label }}</p>
                        @else
                            <p>There is no current assignment on your account.</p>
                        @endif
                        <a class="btn btn-outline-success" href="{{ route('assignments.mine') }}">View room details</a>
                    </section>
                @endif
            </div>

            <div class="col-xl-4">
                <section class="portal-panel p-4 mb-3">
                    <h2 class="h5 mb-3">Quick actions</h2>
                    <div class="d-flex flex-column align-items-start gap-2">
                        <a class="btn btn-outline-success" href="{{ route('applications.index') }}">My applications</a>
                        <a class="btn btn-outline-success" href="{{ route('bills.index') }}">Billing &amp; payments</a>
                        @can('submit-concerns')
                            <a class="btn btn-outline-success" href="{{ route('concerns.create', ['type' => 'maintenance']) }}">Create maintenance request</a>
                        @endcan
                        @if ($user->role === \App\Models\User::RESIDENT)
                            <a class="btn btn-outline-success" href="{{ route('concerns.index') }}">Maintenance and complaints</a>
                        @endif
                    </div>
                </section>
                <section class="portal-panel p-4">
                    <h2 class="h5 mb-3">Notifications &amp; announcements</h2>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="{{ route('notifications.index') }}">View notifications</a>
                        <a href="{{ route('announcements.index') }}">Read announcements</a>
                    </div>
                </section>
            </div>
        </div>
    @endif
</x-portal-layout>
