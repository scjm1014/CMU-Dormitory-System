<x-portal-layout :title="\App\Models\ResidentConcern::TYPES[$type]">
    <header class="mb-4">
        <a href="{{ route('concerns.index', ['type' => $type]) }}">Back to {{ $type === 'maintenance' ? 'maintenance' : 'complaints' }}</a>
        <h1 class="h2 mt-2">{{ \App\Models\ResidentConcern::TYPES[$type] }}</h1>
    </header>
    <section class="portal-panel p-4">
        <h2 class="h5 mb-3">{{ $type === 'maintenance' ? 'New maintenance request' : 'Submit a complaint' }}</h2>
        <x-resident-concern-form :type="$type" />
    </section>
</x-portal-layout>
