@extends('layouts.app')
@section('title', $room->exists ? 'Edit room' : 'New room')
@section('content')
<h3 class="mb-3">{{ $room->exists ? 'Edit room' : 'New room' }}</h3>
<form method="POST" enctype="multipart/form-data" action="{{ $room->exists ? route('rooms.update', $room) : route('rooms.store') }}" class="card card-body">
    @csrf @if ($room->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Building</label><select name="building_id" id="room-building" class="form-select" required>@foreach ($buildings as $b)<option value="{{ $b->id }}" data-floor-count="{{ $b->floors }}" @selected(old('building_id', $room->building_id) == $b->id)>{{ $b->name }} ({{ $b->floors }} floors)</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label">Room number</label><input name="room_number" class="form-control" value="{{ old('room_number', $room->room_number) }}" required></div>
        <div class="col-md-4"><label class="form-label">Floor</label><input type="number" min="1" max="{{ $buildings->firstWhere('id', old('building_id', $room->building_id))?->floors ?? 60 }}" name="floor" id="room-floor" class="form-control" value="{{ old('floor', $room->floor ?? 1) }}" required><div class="form-text" id="floor-limit-help">Choose a floor between 1 and {{ $buildings->firstWhere('id', old('building_id', $room->building_id))?->floors ?? 60 }} for this building.</div></div>
        <div class="col-md-3"><label class="form-label">Type</label><select name="type" class="form-select">@foreach (config('dorm.room_types') as $k => $l)<option value="{{ $k }}" @selected(old('type', $room->type) === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label">Beds (capacity)</label><input type="number" min="1" max="12" name="capacity" class="form-control" value="{{ old('capacity', $room->capacity ?? 2) }}" required>@if ($room->exists)<div class="form-text">Currently occupied: {{ $room->occupants }}</div>@endif</div>
        <div class="col-md-3"><label class="form-label">Monthly rate (₱)</label><input type="number" step="0.01" min="0" name="monthly_rate" class="form-control" value="{{ old('monthly_rate', $room->monthly_rate) }}" required></div>
        <div class="col-md-3"><label class="form-label">Status</label><select name="status" class="form-select"><option value="available" @selected(old('status', $room->status) === 'available')>Available</option><option value="maintenance" @selected(old('status', $room->status) === 'maintenance')>Maintenance</option></select></div>
        <div class="col-12"><label class="form-label">Amenities for tenants</label><textarea name="amenities" class="form-control" rows="2" maxlength="1000" placeholder="Example: Sink, shared bathroom, wardrobe">{{ old('amenities', $room->amenities) }}</textarea><div class="form-text">List the facilities in this room, such as a sink or bathroom.</div></div>
        <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2">{{ old('notes', $room->notes) }}</textarea></div>
        <div class="col-md-6"><label class="form-label">Room picture</label><input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><div class="form-text">Optional. JPG, PNG, or WebP, up to 5 MB.</div></div>
        @if ($room->image_path)
            <div class="col-md-6"><img src="{{ asset('storage/' . $room->image_path) }}" alt="Room {{ $room->room_number }}" class="rounded border" style="max-width: 100%; max-height: 180px; object-fit: cover"><div class="form-check mt-2"><input type="checkbox" name="remove_image" value="1" class="form-check-input" id="remove-room-image"><label class="form-check-label" for="remove-room-image">Remove current picture</label></div></div>
        @endif
    </div>
    <div class="mt-3"><button class="btn btn-primary">Save</button> <a href="{{ route('rooms.index') }}" class="btn btn-link">Cancel</a></div>
</form>
<script>
    const buildingSelect = document.getElementById('room-building');
    const floorInput = document.getElementById('room-floor');
    const floorLimitHelp = document.getElementById('floor-limit-help');

    function updateFloorLimit() {
        const maximumFloor = buildingSelect.selectedOptions[0]?.dataset.floorCount ?? '60';
        floorInput.max = maximumFloor;
        floorLimitHelp.textContent = `Choose a floor between 1 and ${maximumFloor} for this building.`;
    }

    buildingSelect.addEventListener('change', updateFloorLimit);
    updateFloorLimit();
</script>
@endsection
