<x-portal-layout :title="ucfirst($user->role).' portal'">
    <h1 class="h2 mb-4">Welcome, {{ $user->name }}</h1>
    @if ($user->role === \App\Models\User::RESIDENT)
        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <section class="portal-panel p-4 h-100">
                    <h2 class="h5">My room</h2>
                    @if ($assignment)
                        <p>{{ $assignment->bed->room->dormitory->name }} · Room {{ $assignment->bed->room->number }} · {{ $assignment->bed->label }}</p>
                    @else
                        <p>There is no current assignment on your account.</p>
                    @endif
                    <a class="btn btn-primary" href="{{ route('assignments.mine') }}">View room details</a>
                </section>
            </div>
            <div class="col-lg-6">
                <section class="portal-panel p-4 h-100">
                    <h2 class="h5">Resident support</h2>
                    <p>Submit a maintenance request or complaint and track its progress.</p>
                    <a class="btn btn-outline-success" href="{{ route('concerns.index') }}">Maintenance and complaints</a>
                </section>
            </div>
        </div>
    @endif
    <section class="portal-panel p-4">
        <h2 class="h5">Dormitory application</h2>
        @if ($application)
            <p>Application #{{ $application->id }} · {{ ucfirst($application->status) }}</p>
            <a class="btn btn-outline-success" href="{{ route('applications.show', $application) }}">View application and status history</a>
        @elseif ($user->role === \App\Models\User::APPLICANT)
            <p>Complete an application and the roommate preference questionnaire to apply for housing.</p>
            <a class="btn btn-primary" href="{{ route('applications.create') }}">Start an application</a>
        @else
            <p class="mb-0">There are no applications linked to your account.</p>
        @endif
    </section>
</x-portal-layout>
