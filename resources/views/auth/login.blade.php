<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · Dormly</title>
    @include('partials.styles')
</head>
<body class="auth-bg d-flex align-items-center">
<div class="container" style="max-width:440px">
    <div class="text-center mb-4"><div class="auth-brand"><i class="bi bi-house-heart-fill me-2"></i>Dormly</div><div class="text-muted">Sign in to continue</div></div>
    <div class="card"><div class="card-body p-4">
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
        <form method="POST" action="{{ route('login') }}">@csrf
            <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" id="r"><label class="form-check-label" for="r">Remember me</label></div>
            <button class="btn btn-primary w-100 py-2">Sign in</button>
        </form>
        <hr>
        <div class="text-center">New tenant? <a href="{{ route('register') }}" class="fw-semibold">Create an account</a></div>
    </div></div>
</div>
</body>
</html>
