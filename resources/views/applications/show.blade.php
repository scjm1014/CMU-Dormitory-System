<x-portal-layout title="Application #{{ $application->id }}">
    @if (auth()->user()->role === \App\Models\User::APPLICANT && session('status') === 'Application submitted.')
        <header class="mb-4">
            <h1>Application submitted</h1>
            <p class="text-secondary mb-0">Your application has been sent to dormitory staff for review.</p>
        </header>
        <section class="portal-panel p-4 mb-4">
            <h2 class="h5">Submission received</h2>
            <p><x-status-badge variant="success" class="rounded-pill">Application submitted</x-status-badge></p>
            <p class="student-portal-value">Application #{{ $application->id }}</p>
            <a class="btn btn-primary" href="{{ route('applications.show', $application) }}#application-history">Track application</a>
        </section>
    @endif

    <header class="mb-4">
        <h1 class="h2">Application #{{ $application->id }}</h1>
        <p class="text-secondary mb-2">{{ $application->applicant->name }} · {{ $application->form->title }} · Version {{ $application->form->version }}</p>
        <x-student-record-status :status="$application->status" />
    </header>
    @php
        $documents = collect($application->form->sections)->pluck('questions')->collapse()
            ->where('type', 'file')->whereStrict('enabled', true);
        $requiredDocuments = $documents->whereStrict('required', true);
        $submittedDocuments = $requiredDocuments->filter(fn ($question) => filled($application->answers[$question['id']] ?? null));
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-md-7">
            <section class="portal-panel p-4 h-100">
                @can('manage-dormitory')
                    <h2 class="h5 mb-3">Decision</h2>
                    <p class="text-secondary small">Decisions are recorded in the application history.</p>
                    @if ($application->status === \App\Models\DormitoryApplication::SUBMITTED)
                        <form method="post" action="{{ route('manage.applications.decide', $application) }}">
                            @csrf
                            @method('PATCH')
                            @if ($halls->isNotEmpty())
                                <label for="recommendation-hall" class="form-label">Dormitory for roommate recommendations (optional)</label>
                                <select id="recommendation-hall" name="recommendation_dormitory_id" class="form-select mb-3">
                                    <option value="">Use applicant preference if available</option>
                                    @foreach ($halls as $hall)
                                        <option value="{{ $hall->id }}">{{ $hall->name }}</option>
                                    @endforeach
                                </select>
                            @endif
                            <label class="form-label" for="remarks">Decision remarks (required for rejection)</label>
                            <textarea id="remarks" name="remarks" maxlength="2000" class="form-control mb-3">{{ old('remarks') }}</textarea>
                            <button name="status" value="approved" class="btn btn-primary">Approve application</button>
                            <button name="status" value="rejected" class="btn btn-outline-danger">Reject application</button>
                        </form>
                    @endif
                    @if ($application->status === \App\Models\DormitoryApplication::APPROVED)
                        <a href="{{ route('manage.matching.index') }}">Review roommate recommendations</a>
                    @endif
                @else
                    <h2 class="h5 mb-3">Application progress</h2>
                    <x-student-application-progress :status="$application->status" />
                    <x-student-record-status :status="$application->status" />
                @endcan
            </section>
        </div>
        <div class="col-md-5">
            <section class="portal-panel p-4 h-100">
                <h2 class="h5">Document checklist</h2>
                @if ($requiredDocuments->isNotEmpty())
                    <p class="small text-secondary">{{ $submittedDocuments->count() }} of {{ $requiredDocuments->count() }} required uploads received</p>
                @endif
                <ul class="list-unstyled mb-0">
                    @forelse ($documents as $document)
                        <li class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 border-bottom">
                            {{ $document['label'] }}
                            @if (filled($application->answers[$document['id']] ?? null))
                                <a href="{{ route('applications.attachment', [$application, $document['id']]) }}">Download</a>
                                <x-status-badge variant="success" class="rounded-pill">Uploaded</x-status-badge>
                            @else
                                <x-status-badge variant="light" class="rounded-pill">{{ $document['required'] ? 'Missing' : 'Optional' }}</x-status-badge>
                            @endif
                        </li>
                    @empty
                        <li class="small text-secondary">This form has no document uploads.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
    <section class="portal-panel p-4 mb-4">
        <h2 class="h5" id="submitted-answers">Submitted answers</h2>
        @foreach ($application->form->sections as $section)
            <h2 class="h5">{{ $section['title'] }}</h2>
            <dl>
                @foreach ($section['questions'] as $question)
                    @continue(! $question['enabled'])
                    @php
                        $answer = $application->answers[$question['id']] ?? null;
                    @endphp
                    <dt>{{ $question['label'] }}</dt>
                    <dd>
                        @if ($answer === null || $answer === [])
                            —
                        @elseif ($question['type'] === 'file')
                            <a href="{{ route('applications.attachment', [$application, $question['id']]) }}">Download attachment</a>
                        @elseif ($question['type'] === 'boolean')
                            {{ $answer ? 'Yes' : 'No' }}
                        @else
                            {{ is_array($answer) ? implode(', ', $answer) : $answer }}
                        @endif
                    </dd>
                @endforeach
            </dl>
        @endforeach
    </section>
    <section class="portal-panel p-4 mb-4">
        <h2 class="h5" id="submitted-questionnaire">Roommate questionnaire</h2>
        <p class="small text-secondary">{{ $application->questionnaire->count() }} of {{ count(\App\Models\QuestionnaireResponse::CRITERIA) }} criteria answered</p>
        <dl class="mb-0">
            @foreach ($application->questionnaire as $response)
                @php
                    [$label, $options] = \App\Models\QuestionnaireResponse::CRITERIA[$response->criterion];
                @endphp
                <dt>{{ $label }}</dt>
                <dd>
                    @if ($response->criterion === 'smoking')
                        Smokes {{ $response->response['smokes'] ? '· Yes' : '· No' }}.
                        Accepts a smoking roommate {{ $response->response['accepts_smoking'] ? '· Yes' : '· No' }}.
                    @else
                        {{ $options[$response->response['choice']] }}
                    @endif
                    <span class="text-secondary">· {{ \App\Models\QuestionnaireResponse::IMPORTANCE[$response->importance] }}</span>
                </dd>
            @endforeach
        </dl>
    </section>
    <section class="portal-panel p-4">
        <h2 class="h5" id="application-history">Application tracking</h2>
        <div class="table-responsive mb-3">
            <table class="table">
                <thead><tr><th scope="col">Date</th><th scope="col">Application update</th></tr></thead>
                <tbody>
                    @foreach ($application->history as $change)
                        <tr>
                            <td>{{ $change->created_at->timezone('Asia/Manila')->format('M j, Y g:i A') }}</td>
                            <td><x-student-record-status :status="$change->status" /> @if ($change->remarks) {{ $change->remarks }} @endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-portal-layout>
