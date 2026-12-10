<x-portal-layout :title="$concern->subject">
    <section class="portal-panel p-4 mb-4">
        <a href="{{ route('concerns.index', ['type' => $concern->type]) }}">Back to maintenance and complaints</a>
        <h1 class="h2 mt-2">{{ $concern->subject }}</h1>
        <p>{{ \App\Models\ResidentConcern::TYPES[$concern->type] }} · {{ $concern->category }} · {{ \App\Models\ResidentConcern::STATUSES[$concern->status] }}</p>
        <p>Submitted by {{ $concern->resident->name }} on {{ $concern->created_at->timezone('Asia/Manila')->format('M j, Y') }}.</p>
        @if ($concern->assignment)
            <p>{{ $concern->assignment->bed->room->dormitory->name }} · Room {{ $concern->assignment->bed->room->number }}</p>
        @endif
        <p class="preserve-line-breaks">{{ $concern->description }}</p>
        @if ($concern->photo_path)<a href="{{ route('concerns.photo', $concern) }}">Download attached photo</a>@endif
    </section>
    <section class="portal-panel p-4 mb-4">
        <h2 class="h5 mb-3">Progress history</h2>
        @foreach ($concern->updates as $update)
            <article class="border-top py-2">
                <h3 class="h6">{{ \App\Models\ResidentConcern::STATUSES[$update->status] }} · {{ $update->created_at->timezone('Asia/Manila')->format('M j, Y g:i A') }}</h3>
                @if ($update->remarks)<p class="mb-1">{{ $update->remarks }}</p>@endif
                @if ($update->resolution)<p class="mb-1">{{ $update->resolution }}</p>@endif
            </article>
        @endforeach
    </section>
    @can('manage-dormitory')
        @if ($concern->status !== 'resolved')
            <section class="portal-panel p-4">
                <h2 class="h5">Record an update</h2>
                <form method="post" action="{{ route('manage.concerns.update', $concern) }}" class="row g-3">
                    @csrf
                    @method('PATCH')
                    <label class="col-md-4">Status
                        <select class="form-select" name="status">
                            @foreach (\App\Models\ResidentConcern::STATUSES as $key => $label)
                                @continue($key === 'submitted' && $concern->status !== 'submitted')
                                <option value="{{ $key }}" @selected(old('status', $concern->status) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="col-md-4">Priority
                        <select class="form-select" name="priority">
                            @foreach (\App\Models\ResidentConcern::PRIORITIES as $priority)
                                <option value="{{ $priority }}" @selected(old('priority', $concern->priority) === $priority)>{{ ucfirst($priority) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="col-md-4">Category
                        <select class="form-select" name="category">
                            @foreach (\App\Models\ResidentConcern::CATEGORIES[$concern->type] as $category)
                                <option @selected(old('category', $concern->category) === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="col-12">Remarks for the resident<textarea name="remarks" class="form-control" maxlength="3000">{{ old('remarks') }}</textarea></label>
                    <label class="col-12">Resolution details (required when resolving)<textarea name="resolution" class="form-control" maxlength="3000">{{ old('resolution') }}</textarea></label>
                    <div><button class="btn btn-primary">Save update</button></div>
                </form>
            </section>
        @endif
    @endcan
</x-portal-layout>
