@extends('layouts.app')
@section('title', 'My profile')
@section('content')
@php($tenant = $user->isTenant() ? $user->tenant : null)
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">My profile</h3>
</div>

<style>
    .profile-id-card{width:100%;border:1px solid #d8e1f2;border-radius:1.1rem;box-shadow:0 14px 36px rgba(23,46,110,.10);overflow:hidden;background:#fff}
    .profile-id-band{padding:1rem 1.4rem;color:#fff;background:linear-gradient(115deg,#172e6e,#3157ad);display:flex;align-items:center;justify-content:space-between;gap:1rem}
    .profile-id-brand{font:700 1.1rem "Outfit",sans-serif;letter-spacing:.06em;text-transform:uppercase}
    .profile-id-type{font-size:.72rem;font-weight:600;letter-spacing:.13em;text-transform:uppercase;opacity:.8}
    .profile-id-body{padding:1.5rem;display:grid;grid-template-columns:150px minmax(0,1fr);gap:1.5rem;align-items:start}
    .profile-id-photo{width:150px;height:175px;object-fit:cover;border:1px solid #d8e1f2;border-radius:.75rem;background:#f3f6fb;color:#8a98ae;display:grid;place-items:center}
    .profile-id-info{min-width:0}
    .profile-id-name{font:700 1.7rem "Outfit",sans-serif;color:#172e6e;margin:0 0 .2rem}
    .profile-id-role{font-size:.9rem;color:#64748b;margin-bottom:1rem}
    .profile-id-number{display:inline-flex;align-items:center;gap:.5rem;padding:.4rem .75rem;border-radius:.5rem;background:#edf3ff;color:#1e3a8a;font-weight:700;font-size:.88rem;margin-bottom:1rem}
    .profile-id-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.85rem 1.2rem}
    .profile-id-detail{min-width:0;border-top:1px solid #edf0f5;padding-top:.6rem}
    .profile-id-label{display:block;color:#718096;font-size:.68rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;margin-bottom:.2rem}
    .profile-id-value{color:#17243d;font-size:.9rem;overflow-wrap:anywhere}
    .profile-id-actions{display:flex;justify-content:flex-end;margin-top:1.1rem}
    .profile-id-footer{height:7px;background:repeating-linear-gradient(135deg,#d9e5fa 0,#d9e5fa 8px,#fff 8px,#fff 16px)}
    @media(max-width:575.98px){.profile-id-body{grid-template-columns:1fr;padding:1.1rem}.profile-id-photo{width:116px;height:138px}.profile-id-name{font-size:1.4rem}.profile-id-details{gap:.75rem}.profile-id-band{padding:.9rem 1.1rem}}
</style>
<article class="profile-id-card">
    <header class="profile-id-band"><div class="d-flex align-items-center gap-2"><i class="bi bi-house-heart-fill fs-4"></i><span class="profile-id-brand">Dormly</span></div><span class="profile-id-type">Identification card</span></header>
    <div class="profile-id-body">
        @if ($tenant?->profile_image_path)
            <img src="{{ asset('storage/' . $tenant->profile_image_path) }}" alt="{{ $user->name }} profile picture" class="profile-id-photo">
        @else
            <div class="profile-id-photo" role="img" aria-label="No profile picture added"><i class="bi bi-person" style="font-size:3.5rem"></i></div>
        @endif
        <div class="profile-id-info">
            <h4 class="profile-id-name">{{ $user->name }}</h4>
            <div class="profile-id-role">{{ $user->role->label() }}</div>
            <div class="profile-id-number"><i class="bi bi-card-text"></i>{{ $tenant ? 'Student ID' : 'Employee ID' }}: {{ $tenant?->student_no ?: $user->employee_id ?: '—' }}</div>
            <div class="profile-id-details">
                <div class="profile-id-detail"><span class="profile-id-label">Email</span><div class="profile-id-value">{{ $user->email }}</div></div>
                <div class="profile-id-detail"><span class="profile-id-label">Phone</span><div class="profile-id-value">{{ $user->phone ?: '—' }}</div></div>
                <div class="profile-id-detail"><span class="profile-id-label">Birthdate</span><div class="profile-id-value">{{ ($tenant?->birthdate ?? $user->birthdate)?->format('M d, Y') ?? '—' }}</div></div>
                <div class="profile-id-detail"><span class="profile-id-label">Role</span><div class="profile-id-value">{{ $user->role->label() }}</div></div>
                <div class="profile-id-detail"><span class="profile-id-label">Address</span><div class="profile-id-value">{{ $tenant?->address ?: $user->address ?: '—' }}</div></div>
                @if ($tenant)
                    <div class="profile-id-detail"><span class="profile-id-label">Parent / guardian</span><div class="profile-id-value">{{ $tenant->guardian_name ?: '—' }}</div></div>
                    <div class="profile-id-detail"><span class="profile-id-label">Parent / guardian phone</span><div class="profile-id-value">{{ $tenant->guardian_phone ?: '—' }}</div></div>
                @endif
            </div>
            <div class="profile-id-actions"><button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#profileEditor"><i class="bi bi-pencil me-1"></i> Edit profile</button></div>
        </div>
    </div>
    <div class="profile-id-footer" aria-hidden="true"></div>
</article>

<div class="modal fade" id="profileEditor" tabindex="-1" aria-labelledby="profileEditorTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" enctype="multipart/form-data" action="{{ route('profile.update') }}" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header"><h5 class="modal-title" id="profileEditorTitle">Edit profile</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    @if ($tenant)
                        <div class="col-12 d-flex align-items-start gap-3">
                            @if ($tenant->profile_image_path)
                                <img src="{{ asset('storage/' . $tenant->profile_image_path) }}" alt="Profile picture" class="rounded border" style="width: 100px; height: 100px; object-fit: cover">
                            @else
                                <div class="rounded border bg-light text-muted d-flex align-items-center justify-content-center" role="img" aria-label="No profile picture added" style="width: 100px; height: 100px"><i class="bi bi-person" style="font-size: 2.5rem"></i></div>
                            @endif
                            <div class="flex-grow-1"><label class="form-label" for="profile-image">Profile picture</label><input type="file" name="profile_image" id="profile-image" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><div class="form-text">JPG, PNG, or WebP, up to 5 MB.</div>
                                @if ($tenant->profile_image_path)<div class="form-check mt-2"><input type="checkbox" name="remove_profile_image" value="1" class="form-check-input" id="remove-profile-image"><label class="form-check-label" for="remove-profile-image">Remove current picture</label></div>@endif
                            </div>
                        </div>
                        <div class="col-md-6"><label class="form-label" for="first-name">First name</label><input id="first-name" name="first_name" class="form-control" value="{{ old('first_name', $tenant->first_name) }}" required></div>
                        <div class="col-md-6"><label class="form-label" for="last-name">Last name</label><input id="last-name" name="last_name" class="form-control" value="{{ old('last_name', $tenant->last_name) }}" required></div>
                    @else
                        <div class="col-md-6"><label class="form-label" for="profile-name">Name</label><input id="profile-name" name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
                    @endif
                    <div class="col-md-6"><label class="form-label" for="profile-email">Email</label><input type="email" id="profile-email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
                    <div class="col-md-6"><label class="form-label" for="profile-phone">Phone</label><input id="profile-phone" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}"></div>
                    @if ($tenant)
                        <div class="col-md-6"><label class="form-label" for="student-number">Student ID</label><input id="student-number" name="student_no" class="form-control" value="{{ old('student_no', $tenant->student_no) }}"></div>
                        <div class="col-md-6"><label class="form-label" for="guardian-name">Parent / guardian name</label><input id="guardian-name" name="guardian_name" class="form-control" value="{{ old('guardian_name', $tenant->guardian_name) }}"></div>
                        <div class="col-md-6"><label class="form-label" for="guardian-phone">Parent / guardian phone</label><input id="guardian-phone" name="guardian_phone" class="form-control" value="{{ old('guardian_phone', $tenant->guardian_phone) }}"></div>
                        <div class="col-md-6"><label class="form-label" for="birthdate">Birthdate</label><input type="date" id="birthdate" name="birthdate" class="form-control" value="{{ old('birthdate', $tenant->birthdate?->format('Y-m-d')) }}"></div>
                        <div class="col-12"><label class="form-label" for="address">Address</label><textarea id="address" name="address" class="form-control" rows="2" maxlength="1000">{{ old('address', $tenant->address) }}</textarea></div>
                    @else
                        <div class="col-md-6"><label class="form-label" for="employee-id">Employee ID</label><input id="employee-id" name="employee_id" class="form-control" value="{{ old('employee_id', $user->employee_id) }}"></div>
                        <div class="col-md-6"><label class="form-label" for="birthdate">Birthdate</label><input type="date" id="birthdate" name="birthdate" class="form-control" value="{{ old('birthdate', $user->birthdate?->format('Y-m-d')) }}"></div>
                        <div class="col-12"><label class="form-label" for="address">Address</label><textarea id="address" name="address" class="form-control" rows="2" maxlength="1000">{{ old('address', $user->address) }}</textarea></div>
                    @endif
                    <div class="col-md-6"><label class="form-label">Role</label><input class="form-control" value="{{ $user->role->label() }}" disabled><div class="form-text">Role changes are managed by the dorm administrator.</div></div>
                    <div class="col-12"><button class="btn btn-outline-secondary" type="button" id="passwordToggle" aria-expanded="{{ $errors->hasAny(['current_password', 'password']) ? 'true' : 'false' }}" aria-controls="passwordFields"><i class="bi bi-key me-1"></i> Change password</button></div>
                    <div class="col-12" id="passwordFields" @if (! $errors->hasAny(['current_password', 'password'])) hidden @endif><div class="row g-3 border rounded p-3 mx-0">
                        <div class="col-md-4"><label class="form-label" for="current-password">Current password</label><input type="password" id="current-password" name="current_password" class="form-control" autocomplete="current-password"></div>
                        <div class="col-md-4"><label class="form-label" for="new-password">New password</label><input type="password" id="new-password" name="password" class="form-control" autocomplete="new-password"></div>
                        <div class="col-md-4"><label class="form-label" for="confirm-password">Confirm new password</label><input type="password" id="confirm-password" name="password_confirmation" class="form-control" autocomplete="new-password"></div>
                    </div></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div>
        </form>
    </div>
</div>
@if ($errors->any())
    <script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('profileEditor')).show());</script>
@endif
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const passwordToggle = document.getElementById('passwordToggle');
        const passwordFields = document.getElementById('passwordFields');

        passwordToggle.addEventListener('click', () => {
            passwordFields.hidden = ! passwordFields.hidden;
            passwordToggle.setAttribute('aria-expanded', String(! passwordFields.hidden));
        });
    });
</script>
@endsection
