<x-portal-layout title="Application form builder">
    <section class="portal-panel p-4">
        <h1 class="h2">Application form builder</h1>
        @if ($draft)
            <p>Published version {{ $published ?: '—' }}. New submissions use the latest published version.</p>
            <form action="{{ route('manage.form.save') }}" method="post" id="application-form-builder">
                @csrf
                @method('PUT')
                <input type="hidden" name="revision" value="{{ $draft->revision }}">
                <input type="hidden" name="definition" value="{{ old('definition', json_encode($draft->sections, JSON_THROW_ON_ERROR)) }}">
                <label for="form-title" class="form-label">Form title</label>
                <input id="form-title" name="title" class="form-control mb-4" maxlength="150" value="{{ old('title', $draft->title) }}" required>
                <div data-sections class="d-grid gap-3"></div>
                <button type="button" class="btn btn-outline-success mt-3" data-action="add-section">Add section</button>
                <button class="btn btn-primary mt-3">Save draft</button>
                <noscript><p>Enable JavaScript to edit the form.</p></noscript>
            </form>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <a class="btn btn-outline-success" href="{{ route('manage.form.preview') }}">Preview saved draft</a>
                <form method="post" action="{{ route('manage.form.publish') }}">
                    @csrf
                    <input type="hidden" name="revision" value="{{ $draft->revision }}">
                    <button class="btn btn-warning">Publish saved draft</button>
                </form>
            </div>
            <template id="application-section-template">
                <fieldset class="border rounded p-3">
                    <legend class="h6">Section</legend>
                    <label class="form-label d-block">Section title <input class="form-control" data-section-title maxlength="150" required></label>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-action="section-up">Move section up</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-action="section-down">Move section down</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-action="remove-section">Remove section</button>
                    </div>
                    <div data-questions class="d-grid gap-3"></div>
                    <button type="button" class="btn btn-sm btn-outline-success mt-3" data-action="add-question">Add question</button>
                </fieldset>
            </template>
            <template id="application-question-template">
                <fieldset class="border rounded p-3">
                    <legend class="h6">Question</legend>
                    <div class="row g-3">
                        <label class="col-md-7">Question text <input class="form-control" data-question-label maxlength="250" required></label>
                        <label class="col-md-5">Answer type
                            <select class="form-select" data-question-type>
                                @foreach (\App\Models\ApplicationForm::TYPES as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="col-12" data-options-label>Choices, one per line
                            <textarea class="form-control mt-1" rows="3" data-question-options></textarea>
                        </label>
                    </div>
                    <div class="d-flex gap-3 mt-2">
                        <label><input class="form-check-input" type="checkbox" data-question-enabled> Enabled</label>
                        <label><input class="form-check-input" type="checkbox" data-question-required> Required</label>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-action="question-up">Move up</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-action="question-down">Move down</button>
                        <label class="visually-hidden">Move question to section</label>
                        <select class="form-select form-select-sm w-auto" aria-label="Move question to section" data-move-question></select>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-action="remove-question">Remove question</button>
                    </div>
                </fieldset>
            </template>
        @else
            <p>The provisional form has not been initialized on this development database.</p>
        @endif
    </section>
</x-portal-layout>
