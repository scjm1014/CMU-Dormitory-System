<x-portal-layout title="New application">
    <section class="portal-panel p-4">
        @if ($form)
            <h1 class="h2">{{ $form->title }}</h1>
            <p>Form version {{ $form->version }}</p>
            <form method="post" action="{{ route('applications.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="form_id" value="{{ $form->id }}">
                <x-application-fields :form="$form" />
                <h2 class="h4">Roommate preferences</h2>
                <p>Answer each question and choose how important the criterion is to you. Dormitory managers use these answers when reviewing possible roommate pairs.</p>
                @foreach (\App\Models\QuestionnaireResponse::CRITERIA as $criterion => [$label, $options])
                    <fieldset class="border rounded p-3 mb-3">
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
            </form>
        @else
            <h1 class="h2">New application</h1>
            <p>There is no published application form yet.</p>
        @endif
    </section>
</x-portal-layout>
