<x-portal-layout title="Dashboard">
    @if ($user->role === \App\Models\User::APPLICANT)
        <x-applicant-dashboard :user="$user" :application="$application" />
    @else
        <x-resident-dashboard :user="$user" :assignment="$assignment" :outstanding="$outstanding" :concerns="$concerns" :latest-update="$latestUpdate" />
    @endif
</x-portal-layout>
