@extends('layouts.app')
@section('title', $user->exists ? 'Edit user' : 'New user')
@section('content')
<h3 class="mb-3">{{ $user->exists ? 'Edit user' : 'New user' }}</h3>
<form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card card-body">
    @csrf @if ($user->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
        <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
        <div class="col-md-6"><label class="form-label">Phone</label><input name="phone" class="form-control" value="{{ old('phone', $user->phone) }}"></div>
        <div class="col-md-6"><label class="form-label">Role</label>@if ($user->exists && $user->isTenant())<input class="form-control" value="Tenant (self-registered)" disabled>@else<select name="role" class="form-select">@foreach ([\App\Enums\UserRole::Admin, \App\Enums\UserRole::Staff] as $r)<option value="{{ $r->value }}" @selected(old('role', $user->role?->value) === $r->value)>{{ $r->label() }}</option>@endforeach</select>@endif</div>
        @if ($user->exists)
            <div class="col-12"><h5 class="mb-0 mt-2">Change password</h5><div class="form-text">Leave these fields blank to keep the current password.</div></div>
            <div class="col-md-6"><label class="form-label" for="user-password">New password</label><input type="password" id="user-password" name="password" class="form-control" autocomplete="new-password"></div>
            <div class="col-md-6"><label class="form-label" for="user-password-confirmation">Confirm new password</label><input type="password" id="user-password-confirmation" name="password_confirmation" class="form-control" autocomplete="new-password"></div>
        @else
            <div class="col-md-6"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Confirm password</label><input type="password" name="password_confirmation" class="form-control"></div>
        @endif
    </div>
    <div class="mt-3"><button class="btn btn-primary">Save</button> <a href="{{ route('users.index') }}" class="btn btn-link">Cancel</a></div>
</form>
@endsection
