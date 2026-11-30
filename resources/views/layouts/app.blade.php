<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · Dormly</title>
    @include('partials.styles')
</head>
<body>
@php
    $me = auth()->user();
    $pendingReservations = $pendingReservations ?? 0;
    $link = fn ($route, $pattern, $icon, $label) => '<a class="nav-link ' . (request()->routeIs($pattern) ? 'active' : '') . '" href="' . route($route) . '" title="' . e($label) . '"><i class="bi ' . $icon . '"></i><span class="label">' . e($label) . '</span></a>';
@endphp

<aside class="sidebar" id="sidebar">
    <div class="brand-row">
        <a class="brand d-flex align-items-center gap-2" href="{{ route('dashboard') }}" aria-label="Dormly home"><i class="bi bi-house-heart-fill"></i><span class="brand-text">Dormly</span></a>
        <button type="button" class="sb-toggle" id="sbToggle" title="Collapse / expand sidebar" aria-label="Collapse or expand sidebar"><i class="bi bi-layout-sidebar-inset"></i></button>
    </div>
    <nav class="nav flex-column">
        @if ($me->isTenant())
            <div class="section">My dorm</div>
            {!! $link('portal.index', 'portal.index', 'bi-house-heart', 'Room & Bills') !!}
            {!! $link('portal.reserve.create', 'portal.reserve.*', 'bi-calendar2-plus', 'Reserve Room') !!}
            {!! $link('profile.edit', 'profile.*', 'bi-person-circle', 'Profile') !!}
        @else
            {!! $link('dashboard', 'dashboard', 'bi-speedometer2', 'Dashboard') !!}
            <div class="section">Operations</div>
            {!! $link('buildings.index', 'buildings.*', 'bi-buildings', 'Buildings') !!}
            {!! $link('rooms.index', 'rooms.*', 'bi-door-open', 'Rooms') !!}
            {!! $link('tenants.index', 'tenants.*', 'bi-people', 'Tenants') !!}
            <a class="nav-link {{ request()->routeIs('reservations.*') ? 'active' : '' }}" href="{{ route('reservations.index') }}" title="Reservation requests"><i class="bi bi-inbox"></i><span class="label">Reservation Requests</span> @if ($pendingReservations > 0)<span class="badge bg-warning label ms-auto">{{ $pendingReservations }}</span>@endif</a>
            {!! $link('leases.index', 'leases.*', 'bi-file-earmark-text', 'Leases') !!}
            {!! $link('invoices.index', 'invoices.*', 'bi-receipt', 'Billing') !!}
            <div class="section">Insights</div>
            {!! $link('reports.index', 'reports.*', 'bi-bar-chart-line', 'Reports') !!}
            @can('manage-users')
                <div class="section">Administration</div>
                {!! $link('users.index', 'users.*', 'bi-person-gear', 'Users') !!}
            @endcan
            @can('view-audit')
                {!! $link('audit.index', 'audit.*', 'bi-clock-history', 'Audit trail') !!}
            @endcan
        @endif
    </nav>
    <div class="user-box">
        <a href="{{ route('profile.edit') }}" class="user-info" title="My profile"><strong>{{ $me->name }}</strong><small>{{ $me->role->label() }}</small></a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout" title="Logout" aria-label="Logout"><i class="bi bi-box-arrow-right"></i></button></form>
    </div>
</aside>

<div class="content">
    <div class="topbar">
        <button class="btn btn-sm btn-light" type="button" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="bi bi-list fs-5"></i></button>
        <strong><i class="bi bi-house-heart-fill me-1"></i> Dormly</strong>
    </div>
    <main class="container-fluid px-3 px-lg-5 py-4" onclick="document.getElementById('sidebar').classList.remove('open')">
        @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
        @if (session('error'))<div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
        @yield('content')
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Collapse / expand the sidebar; the content area follows via the --sb-w CSS variable. State is remembered.
    document.getElementById('sbToggle').addEventListener('click', function () {
        var collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
        this.setAttribute('aria-expanded', String(!collapsed));
        try { localStorage.setItem('dorm.sidebar', collapsed ? '1' : '0'); } catch (e) {}
    });
</script>
</body>
</html>
