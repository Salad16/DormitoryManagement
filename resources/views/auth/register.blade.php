<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register · Dormly</title>
    @include('partials.styles')
</head>
<body class="auth-bg d-flex align-items-center py-4">
<div class="container" style="max-width:560px">
    <div class="text-center mb-4"><div class="auth-brand"><i class="bi bi-house-heart-fill me-2"></i>Dormly</div><div class="text-muted">Create your tenant account to view your room and bills</div></div>
    <div class="card"><div class="card-body p-4">
        @if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('register') }}">@csrf
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">First name</label><input name="first_name" class="form-control" value="{{ old('first_name') }}" required autofocus></div>
                <div class="col-md-6"><label class="form-label">Last name</label><input name="last_name" class="form-control" value="{{ old('last_name') }}" required></div>
                <div class="col-12"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email') }}" required></div>
                <div class="col-md-6"><label class="form-label">Student no. <small class="text-muted">(if you have one)</small></label><input name="student_no" class="form-control" value="{{ old('student_no') }}"></div>
                <div class="col-md-6"><label class="form-label">Phone</label><input name="phone" class="form-control" value="{{ old('phone') }}"></div>
                <div class="col-md-6"><label class="form-label">Password</label><input type="password" name="password" class="form-control" minlength="8" required></div>
                <div class="col-md-6"><label class="form-label">Confirm password</label><input type="password" name="password_confirmation" class="form-control" required></div>
            </div>
            <p class="small text-muted mt-3 mb-3">Already registered by the dorm office? Use the same email (and student number) to link your account to your room.</p>
            <button class="btn btn-primary w-100 py-2">Create account</button>
        </form>
        <hr>
        <div class="text-center">Already have an account? <a href="{{ route('login') }}" class="fw-semibold">Sign in</a></div>
    </div></div>
</div>
</body>
</html>
