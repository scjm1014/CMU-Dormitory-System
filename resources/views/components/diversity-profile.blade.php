@props(['profile'])
<section class="portal-panel p-4 mt-4">
    <h2 class="h5">Optional background for roommate review</h2>
    <p>Share only what you choose. Dormitory managers can compare these details after reviewing living preferences. Your decision does not affect application eligibility. For location, provide only your municipality or city, province, or region.</p>
    <form method="post" action="{{ route('profile.diversity') }}">
        @csrf
        @method('PUT')
        <div class="row g-3 mb-3">
            @foreach (config('dormitory.diversity_fields') as $field => $label)
                <label class="col-md-6">{{ $label }}
                    <input name="{{ $field }}" class="form-control" maxlength="100" value="{{ old($field, $profile[$field] ?? '') }}">
                </label>
            @endforeach
        </div>
        <fieldset class="mb-3">
            <legend class="h6">Interests</legend>
            <div class="row">
                @foreach (config('dormitory.interests') as $interest)
                    <label class="col-sm-6 col-xl-4">
                        <input type="checkbox" class="form-check-input" name="interests[]" value="{{ $interest }}" @checked(in_array($interest, (array) old('interests', $profile['interests'] ?? []), true))>
                        {{ $interest }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <label class="form-label" for="other-interests">Other interests (separate with commas)</label>
        <input id="other-interests" class="form-control mb-3" name="other_interests" maxlength="200" value="{{ old('other_interests', implode(', ', $profile['other_interests'] ?? [])) }}">
        <button name="consent" value="1" class="btn btn-primary">Share with dormitory managers</button>
        @if ($profile)
            <button name="consent" value="0" class="btn btn-outline-danger">Remove shared background</button>
        @endif
    </form>
</section>
