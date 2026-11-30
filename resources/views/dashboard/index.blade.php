@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<h1 class="page-title">Dashboard</h1>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card stat-card"><div class="stat-label">Total beds</div><div class="stat-value">{{ $beds }}</div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><div class="stat-label">Occupancy</div><div class="stat-value">{{ $occupancyPct }}%</div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><div class="stat-label">Available rooms</div><div class="stat-value">{{ $availableRooms }}</div></div></div>
    <div class="col-6 col-lg-3"><a href="{{ route('reservations.index') }}" class="card stat-card text-decoration-none"><div class="stat-label">Open requests</div><div class="stat-value {{ $pendingReservations ? 'warn' : '' }}">{{ $pendingReservations }}</div></a></div>
</div>
<div class="row g-3">
    <div class="col-6 col-lg-3"><div class="card stat-card"><div class="stat-label">Active leases</div><div class="stat-value sm">{{ $activeLeases }}</div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><div class="stat-label">Overdue invoices</div><div class="stat-value sm {{ $overdue ? 'bad' : '' }}">{{ $overdue }}</div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><div class="stat-label">Receivables</div><div class="stat-value sm">{{ $receivable->format() }}</div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><div class="stat-label">Collected this month</div><div class="stat-value sm">{{ $collectedThisMonth->format() }}</div></div></div>
</div>

<h2 class="section-title">Room matrix</h2>
@forelse ($matrix as $group => $rooms)
    <div class="floor-label">{{ $group }}</div>
    <div class="matrix"><div class="matrix-grid">
        @foreach ($rooms as $room)
            @php
                $names = $room->leases->map(fn ($l) => $l->tenant->first_name . ' ' . $l->tenant->last_name);
                if ($room->isUnderMaintenance()) { $pill = ['warning', 'Maintenance']; }
                elseif ($room->capacityState()->isFull()) { $pill = ['danger', 'Full']; }
                else { $pill = ['success', 'Available']; }
            @endphp
            <a class="room-card" href="{{ route('rooms.show', $room) }}">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="room-no">{{ $room->room_number }}</span>
                    <span class="badge bg-{{ $pill[0] }}">{{ $pill[1] }}</span>
                </div>
                <div class="room-people {{ $names->isEmpty() ? 'empty' : '' }}">
                    @forelse ($names->take(2) as $n){{ $n }}<br>@empty No residents @endforelse
                    @if ($names->count() > 2)<span class="small text-muted">+{{ $names->count() - 2 }} more</span>@endif
                </div>
                <div class="room-beds">{{ $room->occupants }}/{{ $room->capacity }} beds</div>
            </a>
        @endforeach
    </div></div>
@empty
    <div class="card card-body text-muted">No rooms yet. An administrator can add buildings and rooms.</div>
@endforelse

@if ($recent->isNotEmpty())
<h2 class="section-title">Recent activity</h2>
<div class="card">
<ul class="list-group list-group-flush">
    @foreach ($recent as $log)<li class="list-group-item small"><span class="text-muted">{{ $log->created_at->diffForHumans() }}</span> · {{ $log->user?->name ?? 'system' }} · {{ $log->description }}</li>@endforeach
</ul></div>
@endif

<a class="fab" href="{{ route('leases.create') }}"><i class="bi bi-plus-lg"></i> Assign Bed</a>
@endsection
