<nav class="portal-panel p-3 d-grid gap-1" aria-label="Portal navigation">
    <p class="mb-1 small text-secondary">{{ ucfirst((string) auth()->user()->role) }} portal</p>
    <a @class(['portal-nav', 'current' => request()->routeIs('dashboard', 'manage.dashboard')]) href="{{ route('dashboard') }}">Overview</a>
    <a @class(['portal-nav', 'current' => request()->routeIs('profile.*')]) href="{{ route('profile.edit') }}">My profile</a>
    <a @class(['portal-nav', 'current' => request()->routeIs('bills.*')]) href="{{ route('bills.index') }}">Billing and payments</a>
    <a @class(['portal-nav', 'current' => request()->routeIs('announcements.*')]) href="{{ route('announcements.index') }}">Announcements</a>
    @can('view-concerns')
        <a @class(['portal-nav', 'current' => request()->routeIs('concerns.*')]) href="{{ route('concerns.index') }}">Maintenance and complaints</a>
    @endcan
    @can('manage-dormitory')
        <a @class(['portal-nav', 'current' => request()->routeIs('manage.dormitories.*')]) href="{{ route('manage.dormitories.index') }}">Dormitories and rooms</a>
        <a @class(['portal-nav', 'current' => request()->routeIs('manage.assignments.*')]) href="{{ route('manage.assignments.index') }}">Bed assignments</a>
        <a @class(['portal-nav', 'current' => request()->routeIs('manage.matching.*')]) href="{{ route('manage.matching.index') }}">Roommate matching</a>
        <a @class(['portal-nav', 'current' => request()->routeIs('manage.reports.*')]) href="{{ route('manage.reports.index') }}">Reports</a>
        <a @class(['portal-nav', 'current' => request()->routeIs('manage.applications.*')]) href="{{ route('manage.applications.index') }}">Application review</a>
        <a @class(['portal-nav', 'current' => request()->routeIs('manage.form.*')]) href="{{ route('manage.form.edit') }}">Application form builder</a>
    @else
        <a @class(['portal-nav', 'current' => request()->routeIs('applications.*')]) href="{{ route('applications.index') }}">My applications</a>
        @if (auth()->user()->role === \App\Models\User::RESIDENT)
            <a @class(['portal-nav', 'current' => request()->routeIs('assignments.mine')]) href="{{ route('assignments.mine') }}">My room</a>
        @endif
    @endcan
    @can('manage-users')
        <a @class(['portal-nav', 'current' => request()->routeIs('manage.users.*')]) href="{{ route('manage.users.index') }}">User management</a>
    @endcan
</nav>
