<x-portal-layout title="Application review">
    <header class="mb-4">
        <h1>Dormitory applications</h1>
        <p class="text-secondary mb-0">Open an application to review its answers, supporting documents, and decision history.</p>
    </header>
    <section class="portal-panel p-4">
        <h2 class="h5">Review queue</h2>
        <form method="get" class="d-flex flex-wrap align-items-end gap-2 mb-3">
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
