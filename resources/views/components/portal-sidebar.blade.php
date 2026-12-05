@php($concernType = request()->route('concern')?->type ?? request('type'))

<nav class="student-portal-nav d-grid gap-1" aria-label="Manager portal navigation">
    @can('manage-dormitory')
        <x-student-portal-link :href="route('manage.dashboard')" :current="request()->routeIs('manage.dashboard')" icon="layout-dashboard">Dashboard</x-student-portal-link>
        <x-student-portal-link :href="route('manage.applications.index')" :current="request()->routeIs('manage.applications.*', 'applications.show')" icon="file-text">Applications</x-student-portal-link>
        <x-student-portal-link :href="route('manage.matching.index')" :current="request()->routeIs('manage.matching.*')" icon="user">Roommate matching</x-student-portal-link>
        <x-student-portal-link :href="route('manage.assignments.index')" :current="request()->routeIs('manage.assignments.index', 'manage.assignments.compare')" icon="door-open">Room assignment</x-student-portal-link>
        <x-student-portal-link :href="route('manage.assignments.history')" :current="request()->routeIs('manage.assignments.history')" icon="user">Resident assignments</x-student-portal-link>
        <x-student-portal-link :href="route('manage.dormitories.index')" :current="request()->routeIs('manage.dormitories.*')" icon="door-open">Dormitories</x-student-portal-link>
    @endcan
    <x-student-portal-link :href="route('bills.index')" :current="request()->routeIs('bills.*', 'manage.payment-methods.*')" icon="credit-card">Payments</x-student-portal-link>
    @can('view-concerns')
        <x-student-portal-link :href="route('concerns.index', ['type' => 'maintenance'])" :current="request()->routeIs('concerns.*') && $concernType !== 'complaint'" icon="wrench">Maintenance</x-student-portal-link>
        <x-student-portal-link :href="route('concerns.index', ['type' => 'complaint'])" :current="request()->routeIs('concerns.*') && $concernType === 'complaint'" icon="circle-alert">Complaints</x-student-portal-link>
    @endcan
    <x-student-portal-link :href="route('announcements.index')" :current="request()->routeIs('announcements.*')" icon="megaphone">Announcements</x-student-portal-link>
    @can('manage-dormitory')
        <x-student-portal-link :href="route('manage.reports.index')" :current="request()->routeIs('manage.reports.*')" icon="file-text">Reports</x-student-portal-link>
        <x-student-portal-link :href="route('manage.form.edit')" :current="request()->routeIs('manage.form.*')" icon="file-text">Application form builder</x-student-portal-link>
    @endcan
    @can('manage-users')
        <x-student-portal-link :href="route('manage.users.index')" :current="request()->routeIs('manage.users.*')" icon="user">User management</x-student-portal-link>
    @endcan
    <x-student-portal-link :href="route('notifications.index')" :current="request()->routeIs('notifications.*')" icon="bell">Notifications</x-student-portal-link>
    <x-student-portal-link :href="route('profile.edit')" :current="request()->routeIs('profile.*')" icon="user">Account settings</x-student-portal-link>
</nav>
