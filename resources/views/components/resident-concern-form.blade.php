@props(['type'])

<form method="post" action="{{ route('concerns.store') }}" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="type" value="{{ $type }}">
    <div class="row g-3">
        <label class="col-md-6">Category
            <select name="category" class="form-select" required>
                <option value="">Select a category</option>
                @foreach (\App\Models\ResidentConcern::CATEGORIES[$type] as $category)
                    <option @selected(old('category') === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-md-6">{{ $type === 'maintenance' ? 'Issue summary' : 'Concern summary' }}
            <input name="subject" class="form-control" maxlength="150" value="{{ old('subject') }}" required>
        </label>
        <label class="col-12">Description
            <textarea name="description" class="form-control" maxlength="4000" rows="5" required>{{ old('description') }}</textarea>
        </label>
        <label class="col-12">Photo <span class="small text-secondary">(optional JPEG or PNG, up to 4 MB)</span>
            <input name="photo" type="file" class="form-control" accept=".jpg,.jpeg,.png">
        </label>
    </div>

    <p class="text-secondary small mt-3">Dormitory staff will review your submission. Your active room assignment is linked automatically, when available.</p>
    <button class="btn btn-primary">{{ $type === 'maintenance' ? 'Submit maintenance request' : 'Submit complaint' }}</button>
</form>
