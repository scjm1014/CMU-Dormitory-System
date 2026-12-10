<x-portal-layout title="Application" :application-wizard="(bool) $form">
    @if ($form)
        <form method="post" action="{{ route('applications.store') }}" enctype="multipart/form-data" data-applicant-form>
            @csrf
            <input type="hidden" name="form_id" value="{{ $form->id }}">
            <section id="student-information" data-application-step class="applicant-step mb-4">
                <header class="mb-4">
                    <h1 tabindex="-1">Student information</h1>
                    <p class="text-secondary mb-0">Step 1 of 5 · Check your student and contact details.</p>
                </header>
                <div class="portal-panel p-4 applicant-form-fields">
                    <h2 class="h5">Student &amp; contact details</h2>
                    <dl class="row mb-3">
                        <div class="col-md-6"><dt>Full name</dt><dd>{{ auth()->user()->name }}</dd></div>
                        <div class="col-md-6"><dt>Account email</dt><dd>{{ auth()->user()->email }}</dd></div>
                    </dl>
                    <p class="small text-secondary">{{ $form->title }} · Form version {{ $form->version }}</p>
                    <x-application-fields :form="$form" group="information" />
                </div>
                <div class="mt-3" data-application-controls hidden>
                    <a class="btn btn-primary" data-application-link href="#dormitory-preference">Continue to dormitory preference</a>
                </div>
            </section>

            <section id="dormitory-preference" data-application-step class="applicant-step mb-4">
                <header class="mb-4">
                    <h1 tabindex="-1">Dormitory preference</h1>
                    <p class="text-secondary mb-0">Step 2 of 5 · Choose your preferred dormitory.</p>
                </header>
                <div class="portal-panel p-4">
                    <h2 class="h5">Dormitory choice</h2>
                    <x-application-fields :form="$form" group="preference" />
                    <p class="small text-secondary mb-0">Dormitory staff confirm room and bed assignments after approval, subject to availability.</p>
                </div>
                <div class="mt-3" data-application-controls hidden>
                    <a class="btn btn-outline-success me-2" data-application-link href="#student-information">Back to student information</a>
                    <a class="btn btn-primary" data-application-link href="#documents">Continue to documents</a>
                </div>
            </section>

            <section id="documents" data-application-step class="applicant-step mb-4">
                <header class="mb-4">
                    <h1 tabindex="-1">Required documents</h1>
                    <p class="text-secondary mb-0">Step 3 of 5 · Attach the supporting documents requested on this form.</p>
                </header>
                <div class="portal-panel p-4">
                    <h2 class="h5">Supporting documents</h2>
                    @if (collect($form->sections)->pluck('questions')->collapse()->whereStrict('enabled', true)->where('type', 'file')->isEmpty())
                        <p class="text-secondary mb-0">The published form has no document uploads.</p>
                    @else
                        <x-application-fields :form="$form" group="documents" />
                    @endif
                </div>
                <div class="mt-3" data-application-controls hidden>
                    <a class="btn btn-outline-success me-2" data-application-link href="#dormitory-preference">Back to dormitory preference</a>
                    <a class="btn btn-primary" data-application-link href="#questionnaire">Continue to questionnaire</a>
                </div>
            </section>

            <section id="questionnaire" data-application-step class="applicant-step mb-4">
                <header class="mb-4">
                    <h1 tabindex="-1">Roommate preference questionnaire</h1>
                    <p class="text-secondary mb-0">Step 4 of 5 · Share your living preferences and their importance.</p>
                </header>
                <div class="portal-panel p-4">
                    <h2 class="h5">Living preferences</h2>
                    <p class="alert alert-warning small">Dormitory staff use your answers to compare living preferences for roommate recommendations.</p>
                @foreach (\App\Models\QuestionnaireResponse::CRITERIA as $criterion => [$label, $options])
                    <fieldset class="student-questionnaire-item p-3 mb-3">
                        <legend class="h6">{{ $label }}</legend>
                        @if ($criterion === 'smoking')
                            @foreach (['smokes' => 'Do you smoke?', 'accepts_smoking' => 'Are you comfortable with a roommate who smokes?'] as $key => $question)
                                <label class="form-label d-block">
                                    {{ $question }}
                                    <select data-review-label="{{ $question }}" name="preferences[smoking][{{ $key }}]" class="form-select mt-1" required>
                                        <option value="">Select an answer</option>
                                        <option value="1" @selected(old('preferences.smoking.'.$key) === '1')>Yes</option>
                                        <option value="0" @selected(old('preferences.smoking.'.$key) === '0')>No</option>
                                    </select>
                                </label>
                            @endforeach
                        @else
                            <label class="form-label d-block">
                                Your preference
                                <select data-review-label="{{ $label }}" name="preferences[{{ $criterion }}][choice]" class="form-select mt-1" required>
                                    <option value="">Select an answer</option>
                                    @foreach ($options as $key => $choice)
                                        <option value="{{ $key }}" @selected(old('preferences.'.$criterion.'.choice') === $key)>{{ $choice }}</option>
                                    @endforeach
                                </select>
                            </label>
                        @endif
                        <label class="form-label d-block mb-0">
                            How important is this to you?
                            <select data-review-label="{{ $label }} importance" name="preferences[{{ $criterion }}][importance]" class="form-select mt-1" required>
                                <option value="">Select an importance rating</option>
                                @foreach (\App\Models\QuestionnaireResponse::IMPORTANCE as $rating => $meaning)
                                    <option value="{{ $rating }}" @selected((int) old('preferences.'.$criterion.'.importance') === $rating)>{{ $rating }} · {{ $meaning }}</option>
                                @endforeach
                            </select>
                        </label>
                    </fieldset>
                @endforeach
                </div>
                <div class="mt-3" data-application-controls hidden>
                    <a class="btn btn-outline-success me-2" data-application-link href="#documents">Back to documents</a>
                    <a class="btn btn-primary" data-application-link href="#review-submit">Continue to review</a>
                </div>
            </section>

            <section id="review-submit" data-application-step class="applicant-step mb-4">
                <header class="mb-4">
                    <h1 tabindex="-1">Review your application</h1>
                    <p class="text-secondary mb-0">Step 5 of 5 · Check your information before submitting.</p>
                </header>
                <div data-application-review hidden>
                    @foreach (['student-information dormitory-preference documents' => 'Application summary', 'questionnaire' => 'Roommate preferences'] as $reviewFor => $heading)
                        <section class="portal-panel p-4 mb-3">
                            <h2 class="h5">{{ $heading }}</h2>
                            <div class="table-responsive">
                                <table class="table" data-review-for="{{ $reviewFor }}">
                                    <thead><tr><th scope="col">Information</th><th scope="col">Your answer</th></tr></thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </section>
                    @endforeach
                </div>
                <p class="text-secondary">By submitting, you confirm your information is accurate and ready for dormitory staff to review.</p>
                <a class="btn btn-outline-success me-2" data-application-link data-application-controls href="#questionnaire" hidden>Back to questionnaire</a>
                <button class="btn btn-primary">Submit application</button>
            </section>
        </form>
    @else
        <section class="portal-panel p-4">
            <h1 class="h2">New application</h1>
            <p class="mb-0">There is no published application form yet.</p>
        </section>
    @endif
</x-portal-layout>
