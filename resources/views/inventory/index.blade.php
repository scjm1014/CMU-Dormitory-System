<x-portal-layout title="Dormitories">
    <header class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1>Dormitory inventory</h1>
            <p class="text-secondary mb-0">Manage dormitories, rooms, beds, and placement guidance.</p>
        </div>
        <a class="btn btn-primary" href="#add-dormitory">Add dormitory</a>
    </header>
    <section class="portal-panel p-4 mb-4">
        <h2 class="h5">Dormitory list</h2>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th scope="col">Name</th><th scope="col">Rooms</th><th scope="col">Status</th></tr></thead>
                <tbody>
                @forelse ($dormitories as $dormitory)
                    <tr>
                        <th scope="row"><a href="{{ route('manage.dormitories.show', $dormitory) }}">{{ $dormitory->name }}</a></th>
                        <td>{{ $dormitory->rooms_count }}</td>
                        <td>{{ $dormitory->archived_at ? 'Archived' : ($dormitory->is_active ? 'Active' : 'Inactive') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">No dormitories have been added.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $dormitories->links('pagination::bootstrap-5') }}
    </section>
    <section id="add-dormitory" class="portal-panel p-4 manager-section">
        <h2 class="h5">Add a dormitory</h2>
        <form method="post" action="{{ route('manage.dormitories.store') }}" enctype="multipart/form-data">
            @csrf
            <x-dormitory-fields />
            <button class="btn btn-primary mt-3">Add dormitory</button>
        </form>
    </section>
</x-portal-layout>
