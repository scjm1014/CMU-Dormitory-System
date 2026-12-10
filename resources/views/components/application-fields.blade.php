@props(['form', 'preview' => false, 'group' => null])
@foreach ($form->sections as $section)
    @php
        $questions = collect($section['questions'])->whereStrict('enabled', true);
        if ($group) {
            $questions = $questions->filter(fn ($question) => $group === match (true) {
                $question['type'] === 'file' => 'documents',
                $question['id'] === 'hall' => 'preference',
                default => 'information',
            });
        }
    @endphp
    @continue($questions->isEmpty())
    <fieldset class="border-bottom pb-4 mb-4">
        <legend class="h5">{{ $section['title'] }}</legend>
        @foreach ($questions as $question)
            @php
                $key = $question['id'];
                $id = 'question-'.$key;
                $name = 'answers['.$key.']';
                $value = $preview ? null : old('answers.'.$key);
                $required = $question['required'] && ! $preview;
            @endphp
            <div class="mt-3">
                @if (in_array($question['type'], ['radio', 'checkboxes'], true))
                    <fieldset>
                        <legend class="fs-6">{{ $question['label'] }} @if ($question['required']) (required) @endif</legend>
                        @foreach ($question['options'] as $option)
                            <label class="d-block mb-1">
                                @if ($question['type'] === 'checkboxes')
                                    <input class="form-check-input" type="checkbox" name="{{ $name }}[]" value="{{ $option }}" @checked(in_array($option, (array) $value, true))>
                                @else
                                    <input class="form-check-input" type="radio" name="{{ $name }}" value="{{ $option }}" @checked($value === $option) @required($required)>
                                @endif
                                {{ $option }}
                            </label>
                        @endforeach
                    </fieldset>
                @else
                    <label class="form-label" for="{{ $id }}">{{ $question['label'] }} @if ($question['required']) (required) @endif</label>
                    @switch($question['type'])
                        @case('textarea')
                            <textarea class="form-control" id="{{ $id }}" name="{{ $name }}" maxlength="3000" @required($required)>{{ is_scalar($value) ? $value : '' }}</textarea>
                            @break
                        @case('select')
                        @case('boolean')
                            <select class="form-select" id="{{ $id }}" name="{{ $name }}" @required($required)>
                                <option value="">Select an answer</option>
                                @if ($question['type'] === 'boolean')
                                    <option value="1" @selected($value === '1')>Yes</option>
                                    <option value="0" @selected($value === '0')>No</option>
                                @else
                                    @foreach ($question['options'] as $option)
                                        <option value="{{ $option }}" @selected($value === $option)>{{ $option }}</option>
                                    @endforeach
                                @endif
                            </select>
                            @break
                        @case('file')
                            <input class="form-control student-document-upload" type="file" id="{{ $id }}" name="{{ $name }}" accept=".pdf,.jpg,.jpeg,.png" aria-describedby="{{ $id }}-hint" @required($required)>
                            <small class="form-text" id="{{ $id }}-hint">PDF, JPEG, or PNG. Maximum 4 MB.</small>
                            @break
                        @default
                            <input class="form-control" id="{{ $id }}" name="{{ $name }}" type="{{ $question['type'] }}" value="{{ is_scalar($value) ? $value : '' }}" @required($required) @if ($question['type'] === 'text') maxlength="255" @elseif ($question['type'] === 'number') step="any" @endif>
                    @endswitch
                @endif
            </div>
        @endforeach
    </fieldset>
@endforeach
