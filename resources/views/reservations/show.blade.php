@extends('layouts.app')
@section('title', 'Reservation #' . $reservation->id)
@section('content')
<h3>Reservation #{{ $reservation->id }} <span class="badge bg-{{ $reservation->status->badge() }}">{{ $reservation->status->label() }}</span></h3>
<div class="card card-body mb-3"><div class="row g-3">
    <div class="col-md-4"><strong>Tenant</strong><br><a href="{{ route('tenants.show', $reservation->tenant) }}">{{ $reservation->tenant->fullName() }}</a><br><span class="small text-muted">{{ $reservation->tenant->email }} {{ $reservation->tenant->phone }}</span></div>
    <div class="col-md-4"><strong>{{ $reservation->occupant_type->label() }}</strong><br>{{ $reservation->occupant_type->idLabel() }}: {{ $reservation->id_number }}@if ($reservation->affiliation)<br><span class="small text-muted">{{ $reservation->occupant_type->affiliationLabel() }}: {{ $reservation->affiliation }}</span>@endif</div>
    <div class="col-md-4"><strong>Requested room</strong><br><a href="{{ route('rooms.show', $reservation->room) }}">{{ $reservation->room->label() }}</a><br><span class="small text-muted">{{ $reservation->room->freeBeds() }} free bed(s) · {{ $reservation->room->rate()->format() }}/month{{ $reservation->room->isUnderMaintenance() ? ' · UNDER MAINTENANCE' : '' }}</span></div>
    <div class="col-md-4"><strong>Dates</strong><br>{{ $reservation->start_date->format('M d, Y') }} – {{ $reservation->end_date->format('M d, Y') }}</div>
    <div class="col-md-4"><strong>Sent</strong><br>{{ $reservation->created_at->format('M d, Y H:i') }}</div>
    <div class="col-md-4"><strong>Message</strong><br>{{ $reservation->message ?: '—' }}</div>
    @if ($reservation->decided_at)
    <div class="col-md-4"><strong>Decided by</strong><br>{{ $reservation->decider?->name ?? 'Tenant' }} · {{ $reservation->decided_at->format('M d, Y H:i') }}</div>
    <div class="col-md-4"><strong>Note</strong><br>{{ $reservation->decision_note ?: '—' }}</div>
    @endif
    @if ($reservation->lease)<div class="col-md-4"><strong>Lease</strong><br><a href="{{ route('leases.show', $reservation->lease) }}">Lease #{{ $reservation->lease->id }}</a></div>@endif
</div></div>

@if ($reservation->status === \App\Enums\ReservationStatus::Pending)
<div class="row g-3">
    <div class="col-md-6"><form method="POST" action="{{ route('reservations.approve', $reservation) }}" class="card card-body border-success">@csrf
        <label class="form-label text-success fw-semibold">Approve</label>
        <p class="small text-muted">Creates a pending lease for this tenant and room. All lease rules still apply (capacity, maintenance, one lease per tenant).</p>
        <input name="note" class="form-control mb-2" placeholder="Note to tenant (optional)">
        <div class="row g-2 mb-2">
            <div class="col"><input type="number" step="0.01" min="0" name="monthly_rate" class="form-control" placeholder="Monthly rate (blank = room rate)"></div>
            <div class="col"><input type="number" step="0.01" min="0" name="deposit" class="form-control" placeholder="Deposit"></div>
        </div>
        <button class="btn btn-success">Approve &amp; Create Lease</button>
    </form></div>
    <div class="col-md-6"><form method="POST" action="{{ route('reservations.reject', $reservation) }}" class="card card-body border-danger">@csrf
        <label class="form-label text-danger fw-semibold">Reject</label>
        <p class="small text-muted">The tenant will see your reason.</p>
        <input name="reason" class="form-control mb-2" placeholder="Reason (required)" required>
        <button class="btn btn-danger" onclick="return confirm('Reject this request?')">Reject</button>
    </form></div>
</div>
@endif
<p class="mt-3"><a href="{{ route('reservations.index') }}">← Back to requests</a></p>
@endsection
