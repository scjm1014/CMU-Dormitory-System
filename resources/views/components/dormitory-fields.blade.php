@props(['dormitory' => null])
<div class="row g-3">
    <label class="col-md-6">Dormitory name
        <input class="form-control" name="name" value="{{ old('name', $dormitory?->name) }}" maxlength="180" required>
    </label>
    <label class="col-md-6">Location
        <input class="form-control" name="location" value="{{ old('location', $dormitory?->location) }}" maxlength="255">
    </label>
    <label class="col-md-6">Description
        <textarea class="form-control" name="description" maxlength="2000">{{ old('description', $dormitory?->description) }}</textarea>
    </label>
    <label class="col-md-6">Facilities
        <textarea class="form-control" name="facilities" maxlength="2000">{{ old('facilities', $dormitory?->facilities) }}</textarea>
    </label>
    <label class="col-12">Placement guidance for managers
        <textarea class="form-control" name="assignment_guidance" maxlength="3000">{{ old('assignment_guidance', $dormitory?->assignment_guidance) }}</textarea>
        <small class="form-text">Record approved local considerations for manual review.</small>
    </label>
    <label class="col-md-6">Photo (JPEG, PNG, or WebP, up to 4 MB)
        <input class="form-control" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp">
    </label>
    @if ($dormitory)
        <label class="col-md-6">Status
            <select class="form-select" name="state">
                <option value="active" @selected($dormitory->is_active)>Active</option>
                <option value="inactive" @selected(! $dormitory->is_active && ! $dormitory->archived_at)>Inactive</option>
                <option value="archived" @selected($dormitory->archived_at)>Archived</option>
            </select>
        </label>
    @endif
</div>
