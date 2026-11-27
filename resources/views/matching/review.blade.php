@if ($pair['left_rank'] && $pair['right_rank'])
    @php
        $left = $pair['left']->id;
        $right = $pair['right']->id;
        $review = ($run->reviews ?? [])[min($left, $right).':'.max($left, $right)] ?? null;
    @endphp
    <p>Mutual preference ranks · {{ $pair['left']->name }} {{ $pair['left_rank'] }}, {{ $pair['right']->name }} {{ $pair['right_rank'] }}.</p>
    @if ($review)
        <p>Manager review · {{ ucfirst($review['decision']) }} @if ($review['remarks']) — {{ $review['remarks'] }} @endif</p>
    @endif
    <form method="post" action="{{ route('manage.matching.review', $run) }}" class="d-flex flex-wrap gap-2 align-items-end">
        @csrf
        @method('PATCH')
        <input type="hidden" name="left" value="{{ $left }}">
        <input type="hidden" name="right" value="{{ $right }}">
        <label>Review notes<input name="remarks" maxlength="1500" class="form-control" value="{{ $review['remarks'] ?? '' }}"></label>
        <button name="decision" value="accepted" class="btn btn-outline-success">Accept for review</button>
        <button name="decision" value="rejected" class="btn btn-outline-danger">Reject pairing</button>
    </form>
@else
    <p>This pair was excluded from the mutual preference lists.</p>
@endif
