@props(['room' => null])
<div class="row g-3">
    <label class="col-md-3">Room number
        <input class="form-control" name="number" value="{{ $room?->number }}" maxlength="60" required>
    </label>
    <label class="col-md-3">Room type
        <input class="form-control" name="room_type" value="{{ $room?->room_type }}" maxlength="100">
    </label>
    <label class="col-md-3">Capacity
        <input class="form-control" type="number" min="1" max="100" name="capacity" value="{{ $room?->capacity }}" required>
    </label>
    @if ($room)
        <label class="col-md-3">Status
            <select class="form-select" name="is_active">
                <option value="1" @selected($room->is_active)>Active</option>
                <option value="0" @selected(! $room->is_active)>Inactive</option>
            </select>
        </label>
    @endif
</div>
