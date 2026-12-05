<x-portal-layout title="New application">
    @if ($form)
        <header class="mb-4">
            <h1 class="mb-2">Dormitory application</h1>
            <p class="text-secondary mb-0">{{ $form->title }} · Form version {{ $form->version }}</p>
        </header>

        <div class="row g-3 align-items-start">
            <div class="col-xl-8">
                <form method="post" action="{{ route('applications.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="form_id" value="{{ $form->id }}">
                    <section class="portal-panel p-4 mb-3">
                        <x-application-fields :form="$form" />
                    </section>
                    <section class="portal-panel p-4">
                        <h2 class="h5 mb-3">Roommate Preference Questionnaire</h2>
                        <p class="alert alert-warning small">Choose how important each preference is to you. Dormitory managers use these answers to compare roommate preferences.</p>
                        @foreach (\App\Models\QuestionnaireResponse::CRITERIA as $criterion => [$label, $options])
                            <fieldset class="student-questionnaire-item p-3 mb-3">
                                <legend class="h6">{{ $label }}</legend>
                                @if ($criterion === 'smoking')
                                    @foreach (['smokes' => 'Do you smoke?', 'accepts_smoking' => 'Are you comfortable with a roommate who smokes?'] as $key => $question)
                                        <label class="form-label d-block">
                                            {{ $question }}
                                            <select name="preferences[smoking][{{ $key }}]" class="form-select mt-1" required>
                                                <option value="">Select an answer</option>
                                                <option value="1" @selected(old('preferences.smoking.'.$key) === '1')>Yes</option>
                                                <option value="0" @selected(old('preferences.smoking.'.$key) === '0')>No</option>
                                            </select>
                                        </label>
                                    @endforeach
                                @else
                                    <label class="form-label d-block">
                                        Your preference
                                        <select name="preferences[{{ $criterion }}][choice]" class="form-select mt-1" required>
                                            <option value="">Select an answer</option>
                                            @foreach ($options as $key => $choice)
                                                <option value="{{ $key }}" @selected(old('preferences.'.$criterion.'.choice') === $key)>{{ $choice }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                @endif
                                <label class="form-label d-block mb-0">
                                    How important is this to you?
                                    <select name="preferences[{{ $criterion }}][importance]" class="form-select mt-1" required>
                                        <option value="">Select an importance rating</option>
                                        @foreach (\App\Models\QuestionnaireResponse::IMPORTANCE as $rating => $meaning)
                                            <option value="{{ $rating }}" @selected((int) old('preferences.'.$criterion.'.importance') === $rating)>{{ $rating }} · {{ $meaning }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            </fieldset>
                        @endforeach
                        <button class="btn btn-primary">Submit application</button>
                    </section>
                </form>
            </div>
            <aside class="col-xl-4">
                <section class="portal-panel p-4">
                    <h2 class="h5">Application summary</h2>
                    <p class="fw-semibold mb-1">{{ auth()->user()->name }}</p>
                    <p class="text-secondary small">{{ auth()->user()->email }}</p>
                    <x-student-record-status status="draft" label="Not submitted" />
                </section>
            </aside>
        </div>
    @else
        <section class="portal-panel p-4">
            <h1 class="h2">New application</h1>
            <p class="mb-0">There is no published application form yet.</p>
        </section>
    @endif
</x-portal-layout>
