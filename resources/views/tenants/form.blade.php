@extends('layouts.app')
@section('title', $tenant->exists ? 'Edit tenant' : 'Register tenant')
@section('content')
<h3 class="mb-3">{{ $tenant->exists ? 'Edit tenant' : 'Register tenant' }}</h3>
<form method="POST" action="{{ $tenant->exists ? route('tenants.update', $tenant) : route('tenants.store') }}" class="card card-body">
    @csrf @if ($tenant->exists) @method('PUT') @endif
    <div class="row g-3">
        @if ($tenant->profile_image_path)
            <div class="col-12"><img src="{{ asset('storage/' . $tenant->profile_image_path) }}" alt="{{ $tenant->fullName() }} profile picture" class="rounded border" style="width: 120px; height: 120px; object-fit: cover"><div class="form-text">The tenant can change their profile picture from My profile.</div></div>
        @endif
        <div class="col-md-4"><label class="form-label">First name</label><input name="first_name" class="form-control" value="{{ old('first_name', $tenant->first_name) }}" required></div>
        <div class="col-md-4"><label class="form-label">Last name</label><input name="last_name" class="form-control" value="{{ old('last_name', $tenant->last_name) }}" required></div>
        <div class="col-md-4"><label class="form-label">Student no.</label><input name="student_no" class="form-control" value="{{ old('student_no', $tenant->student_no) }}"></div>
        <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email', $tenant->email) }}" required></div>
        <div class="col-md-6"><label class="form-label">Phone</label><input name="phone" class="form-control" value="{{ old('phone', $tenant->phone) }}"></div>
        <div class="col-md-6"><label class="form-label">Birthdate</label><input type="date" name="birthdate" class="form-control" value="{{ old('birthdate', $tenant->birthdate?->format('Y-m-d')) }}"></div>
        <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2" maxlength="1000">{{ old('address', $tenant->address) }}</textarea></div>
        <div class="col-md-6"><label class="form-label">Parent / guardian name</label><input name="guardian_name" class="form-control" value="{{ old('guardian_name', $tenant->guardian_name) }}"></div>
        <div class="col-md-6"><label class="form-label">Parent / guardian phone</label><input name="guardian_phone" class="form-control" value="{{ old('guardian_phone', $tenant->guardian_phone) }}"></div>
        <div class="col-12"><div class="form-check"><input type="checkbox" class="form-check-input" name="is_active" value="1" id="act" @checked(old('is_active', $tenant->is_active))><label class="form-check-label" for="act">Active</label></div></div>
    </div>
    <div class="mt-3"><button class="btn btn-primary">Save</button> <a href="{{ route('tenants.index') }}" class="btn btn-link">Cancel</a></div>
</form>
@endsection
