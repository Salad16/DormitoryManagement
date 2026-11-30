@extends('layouts.app')
@section('title', $building->exists ? 'Edit building' : 'New building')
@section('content')
<h3 class="mb-3">{{ $building->exists ? 'Edit building' : 'New building' }}</h3>
<form method="POST" enctype="multipart/form-data" action="{{ $building->exists ? route('buildings.update', $building) : route('buildings.store') }}" class="card card-body">
    @csrf @if ($building->exists) @method('PUT') @endif
    <div class="row g-3">
        @if ($building->image_path)
            <div class="col-12"><img src="{{ asset('storage/' . $building->image_path) }}" alt="{{ $building->name }}" class="rounded border" style="max-width: 220px; max-height: 180px; object-fit: cover"><div class="form-check mt-2"><input type="checkbox" name="remove_image" value="1" class="form-check-input" id="remove-building-image"><label class="form-check-label" for="remove-building-image">Remove current picture</label></div></div>
        @endif
        <div class="col-md-6"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name', $building->name) }}" required></div>
        <div class="col-md-4"><label class="form-label">Address</label><input name="address" class="form-control" value="{{ old('address', $building->address) }}"></div>
        <div class="col-md-2"><label class="form-label">Floors</label><input type="number" min="1" name="floors" class="form-control" value="{{ old('floors', $building->floors ?? 1) }}" required></div>
        <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3" maxlength="2000" placeholder="Add details about this building">{{ old('description', $building->description) }}</textarea></div>
        <div class="col-md-6"><label class="form-label">Building picture</label><input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><div class="form-text">Optional. JPG, PNG, or WebP, up to 5 MB.</div></div>
    </div>
    <div class="mt-3"><button class="btn btn-primary">Save</button> <a href="{{ route('buildings.index') }}" class="btn btn-link">Cancel</a></div>
</form>
@endsection
