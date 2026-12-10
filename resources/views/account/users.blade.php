<x-portal-layout title="User management">
    <section class="portal-panel p-3 p-lg-4">
        <h1 class="h2 mb-3">User management</h1>
        <form method="get" action="{{ route('manage.users.index') }}" class="d-flex gap-2 mb-4" role="search">
            <label for="search" class="visually-hidden">Search by name or email</label>
            <input id="search" name="search" value="{{ $search }}" maxlength="100" type="search" class="form-control" placeholder="Search by name or email">
            <button class="btn btn-primary">Search</button>
        </form>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th scope="col">Account</th><th scope="col">Access</th></tr></thead>
                <tbody>
                    @forelse ($users as $account)
                        <tr>
                            <th scope="row">
                                {{ $account->name }}
                                <span class="d-block fw-normal text-secondary">{{ $account->email }}</span>
                            </th>
                            <td>
                                @if ($account->is(auth()->user()))
                                    <span class="text-secondary">Manager · Your account</span>
                                @else
                                    <form method="post" action="{{ route('manage.users.update', $account) }}" class="d-flex flex-wrap gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" aria-label="Role for {{ $account->name }}" class="form-select form-select-sm w-auto">
                                            @foreach ([\App\Models\User::APPLICANT, \App\Models\User::RESIDENT, \App\Models\User::MANAGER] as $role)
                                                <option value="{{ $role }}" @selected($account->role === $role)>{{ ucfirst($role) }}</option>
                                            @endforeach
                                        </select>
                                        <select name="is_active" aria-label="Status for {{ $account->name }}" class="form-select form-select-sm w-auto">
                                            <option value="1" @selected($account->is_active)>Active</option>
                                            <option value="0" @selected(! $account->is_active)>Inactive</option>
                                        </select>
                                        <button class="btn btn-sm btn-outline-success">Save</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="text-secondary">No accounts match your search.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links('pagination::bootstrap-5') }}
    </section>
</x-portal-layout>
