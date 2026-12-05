@props(['title', 'applicationWizard' => false])

@php
    $applicantPortal = auth()->user()->role === \App\Models\User::APPLICANT;
    $managerPortal = auth()->user()->isManager();
    $portalLabel = match (true) {
        $managerPortal => 'Manager portal',
        $applicantPortal => 'Applicant portal',
        default => 'Resident portal',
    };
@endphp

<div class="student-portal">
    <aside class="student-portal-sidebar">
        <img class="student-portal-sidebar-photo" src="{{ asset('images/cmu-campus-auth.png') }}" alt="">
        <a class="d-inline-block mb-3" href="{{ route('dashboard') }}">
            <img class="student-portal-logo img-fluid" src="{{ asset('images/cmu-logo.png') }}" width="4374" height="1588" alt="Central Mindanao University dashboard">
        </a>
        <p class="fw-semibold mb-0">CMU Dormitories</p>
        <p class="student-portal-sidebar-label mb-3">{{ $portalLabel }}</p>
        @if ($managerPortal)
            <x-portal-sidebar />
        @else
            @php($concernType = request()->route('concern')?->type ?? request('type'))
            <nav class="student-portal-nav d-grid gap-1" aria-label="Student portal navigation">
                <x-student-portal-link :href="route('dashboard')" :current="request()->routeIs('dashboard')" icon="layout-dashboard">Dashboard</x-student-portal-link>
                @if ($applicantPortal && $applicationWizard)
                    @foreach (['student-information' => ['Application', 'file-text'], 'dormitory-preference' => ['Dormitory preference', 'door-open'], 'documents' => ['Documents', 'file-text'], 'questionnaire' => ['Roommate questionnaire', 'layout-dashboard'], 'review-submit' => ['Review & submit', 'file-text']] as $anchor => [$label, $icon])
                        <x-student-portal-link :href="'#'.$anchor" :icon="$icon" data-application-link>{{ $label }}</x-student-portal-link>
                    @endforeach
                    <x-student-portal-link :href="route('applications.index')" icon="file-text">Application tracking</x-student-portal-link>
                @elseif ($applicantPortal)
                    <x-student-portal-link :href="route('applications.index')" :current="request()->routeIs('applications.index', 'applications.show')" icon="file-text">Application tracking</x-student-portal-link>
                @endif
                @if (auth()->user()->role === \App\Models\User::RESIDENT)
                    <x-student-portal-link :href="route('assignments.mine')" :current="request()->routeIs('assignments.mine')" icon="door-open">Room &amp; bed</x-student-portal-link>
                @endif
                <x-student-portal-link :href="route('bills.index')" :current="request()->routeIs('bills.*')" icon="credit-card">Billing &amp; payments</x-student-portal-link>
                @can('view-concerns')
                    <x-student-portal-link :href="route('concerns.index', ['type' => 'maintenance'])" :current="request()->routeIs('concerns.*') && $concernType !== 'complaint'" icon="wrench">Maintenance</x-student-portal-link>
                    <x-student-portal-link :href="route('concerns.index', ['type' => 'complaint'])" :current="request()->routeIs('concerns.*') && $concernType === 'complaint'" icon="circle-alert">Complaints</x-student-portal-link>
                @endcan
                <x-student-portal-link :href="route('notifications.index')" :current="request()->routeIs('notifications.*')" icon="bell">Notifications</x-student-portal-link>
                <x-student-portal-link :href="route('announcements.index')" :current="request()->routeIs('announcements.*')" icon="megaphone">Announcements</x-student-portal-link>
                @unless ($applicantPortal)
                    <x-student-portal-link :href="route('profile.edit')" :current="request()->routeIs('profile.*')" icon="user">My profile</x-student-portal-link>
                @endunless
            </nav>
        @endif
    </aside>

    <div class="student-portal-workspace">
        <header class="student-portal-topbar d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="text-secondary">Dormitory Services</span>
            <nav class="d-flex flex-wrap align-items-center gap-3" aria-label="Account navigation">
                <a class="student-portal-notifications position-relative d-inline-flex align-items-center p-2 text-decoration-none" href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                    <x-student-portal-icon name="bell" />
                    <span class="visually-hidden">Notifications</span>
                    @if ($unreadCount = auth()->user()->unreadNotifications()->count())
                        <x-status-badge variant="warning" class="position-absolute top-0 start-100 translate-middle rounded-pill"><span aria-hidden="true">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span><span class="visually-hidden">{{ $unreadCount }} unread</span></x-status-badge>
                    @endif
                </a>
                <details class="portal-account-menu">
                    <summary class="student-portal-account-name fw-bold py-2">{{ auth()->user()->name }}@if ($managerPortal) <span class="text-secondary small">· Dorm Manager</span>@endif</summary>
                    <div class="portal-account-links rounded shadow-sm p-2">
                        <a class="portal-nav d-block" href="{{ route('profile.edit') }}">My profile</a>
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button class="btn btn-link portal-nav">Sign out</button>
                        </form>
                    </div>
                </details>
            </nav>
        </header>

        <main id="main-content" class="student-portal-content">
            <p class="student-portal-eyebrow">{{ $portalLabel }} / {{ $title }}</p>
            <x-portal-feedback />
            {{ $slot }}
        </main>
    </div>
</div>
