<x-portal-layout title="Application review">
    <section class="portal-panel p-4">
        <h1 class="h2">Application review</h1>
        <form method="get" class="d-flex align-items-end gap-2 mb-3">
            <label>Status
                <select class="form-select" name="status">
                    <option value="">All</option>
                    @foreach (['submitted', 'approved', 'rejected'] as $option)
                        <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst($option) }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn-outline-success">Filter</button>
        </form>
        <x-application-list :applications="$applications" :manager="true" />
    </section>
</x-portal-layout>
