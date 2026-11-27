<x-portal-layout title="Dormitories">
    <section class="portal-panel p-4 mb-4">
        <h1 class="h2">Dormitories</h1>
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
    <section class="portal-panel p-4">
        <h2 class="h5">Add a dormitory</h2>
        <form method="post" action="{{ route('manage.dormitories.store') }}" enctype="multipart/form-data">
            @csrf
            <x-dormitory-fields />
            <button class="btn btn-primary mt-3">Add dormitory</button>
        </form>
    </section>
</x-portal-layout>
