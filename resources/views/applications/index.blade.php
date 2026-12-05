<x-portal-layout title="My applications">
    <section class="portal-panel p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h1 class="h2 mb-1">My applications</h1>
                <p class="text-secondary mb-0">Track your decisions and review submitted requirements.</p>
            </div>
            @can('apply-for-housing')
                <a class="btn btn-primary" href="{{ route('applications.create') }}">Start an application</a>
            @endcan
        </div>
        <x-application-list :applications="$applications" />
    </section>
</x-portal-layout>
