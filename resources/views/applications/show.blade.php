<x-portal-layout title="Application #{{ $application->id }}">
    <section class="portal-panel p-4 mb-4">
        <h1 class="h2">Application #{{ $application->id }}</h1>
        <p>{{ $application->applicant->name }} · {{ ucfirst($application->status) }}</p>
        <p>{{ $application->form->title }} · Version {{ $application->form->version }}</p>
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
        <h2 class="h5">Roommate questionnaire</h2>
        <dl>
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
        <h2 class="h5">Status history</h2>
        <ul>
            @foreach ($application->history as $change)
                <li>{{ ucfirst($change->status) }} · {{ $change->created_at->timezone('Asia/Manila')->format('M j, Y g:i A') }} @if ($change->remarks) — {{ $change->remarks }} @endif</li>
            @endforeach
        </ul>
        @can('manage-dormitory')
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
        @endcan
    </section>
</x-portal-layout>
