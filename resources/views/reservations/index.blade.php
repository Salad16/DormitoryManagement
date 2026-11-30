@extends('layouts.app')
@section('title', 'Reservation requests')
@section('content')
<h3 class="mb-1">Reservation requests</h3>
<p class="text-muted">Tenants who cannot visit the dorm can reserve a room online. Approve or reject their requests here.</p>
<form class="row g-2 mb-3" method="GET">
    <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search tenant"></div>
    <div class="col-md-3"><select name="status" class="form-select"><option value="all" @selected($status === 'all')>All statuses</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($status === $s->value)>{{ $s->label() }}</option>@endforeach</select></div>
    <div class="col-md-3"><select name="type" class="form-select"><option value="">Student &amp; teacher</option>@foreach (\App\Enums\OccupantType::cases() as $t)<option value="{{ $t->value }}" @selected(request('type') === $t->value)>{{ $t->label() }}</option>@endforeach</select></div>
    <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
<thead><tr><th>Sent</th><th>Tenant</th><th>Type</th><th>Room</th><th>Dates</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($requests as $r)
<tr><td>{{ $r->created_at->format('M d, Y') }}</td><td>{{ $r->tenant->fullName() }}</td>
<td><span class="badge bg-{{ $r->occupant_type === \App\Enums\OccupantType::Teacher ? 'info text-dark' : 'primary' }}">{{ $r->occupant_type->label() }}</span><div class="small text-muted">{{ $r->id_number }}</div></td>
<td>{{ $r->room->label() }}</td><td>{{ $r->start_date->format('M d') }} – {{ $r->end_date->format('M d, Y') }}</td>
<td><span class="badge bg-{{ $r->status->badge() }}">{{ $r->status->label() }}</span></td>
<td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('reservations.show', $r) }}">{{ $r->status === \App\Enums\ReservationStatus::Pending ? 'Review' : 'View' }}</a></td></tr>
@empty<tr><td colspan="7" class="text-center text-muted py-4">No requests found.</td></tr>@endforelse
</tbody></table></div></div>
<div class="mt-3">{{ $requests->links() }}</div>
@endsection
