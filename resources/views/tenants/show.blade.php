@extends('layouts.app')
@section('title', $tenant->fullName())
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><div class="d-flex align-items-center gap-3">@if ($tenant->profile_image_path)<img src="{{ asset('storage/' . $tenant->profile_image_path) }}" alt="{{ $tenant->fullName() }}" class="rounded-circle border" style="width: 72px; height: 72px; object-fit: cover">@else<div class="rounded-circle bg-light border d-flex align-items-center justify-content-center text-muted" role="img" aria-label="No profile picture added" style="width: 72px; height: 72px"><i class="bi bi-person" style="font-size: 1.75rem"></i></div>@endif<h3 class="mb-0">{{ $tenant->fullName() }}</h3></div><a href="{{ route('tenants.edit', $tenant) }}" class="btn btn-outline-primary">Edit</a></div>
<div class="card card-body mb-3"><div class="row">
<div class="col-md-4"><strong>Email</strong><br>{{ $tenant->email }}</div><div class="col-md-4"><strong>Phone</strong><br>{{ $tenant->phone ?: '—' }}</div>
<div class="col-md-4"><strong>Birthdate</strong><br>{{ $tenant->birthdate?->format('M d, Y') ?? '—' }}</div><div class="col-md-8"><strong>Address</strong><br>{{ $tenant->address ?: '—' }}</div>
<div class="col-md-4"><strong>Type</strong><br>{{ $tenant->occupant_type?->label() ?? '—' }}</div>
<div class="col-md-4"><strong>Parent / guardian name</strong><br>{{ $tenant->guardian_name ?: '—' }}</div><div class="col-md-4"><strong>Parent / guardian phone</strong><br>{{ $tenant->guardian_phone ?: '—' }}</div></div></div>
<div class="card"><div class="card-header d-flex justify-content-between">Leases @if (! $tenant->hasOpenLease() && $tenant->is_active)<a class="btn btn-sm btn-primary" href="{{ route('leases.create', ['tenant_id' => $tenant->id]) }}">New lease</a>@endif</div>
<div class="table-responsive"><table class="table mb-0"><thead><tr><th>Room</th><th>Start</th><th>End</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($tenant->leases as $l)<tr><td>{{ $l->room->label() }}</td><td>{{ $l->start_date->format('M d, Y') }}</td><td>{{ $l->end_date->format('M d, Y') }}</td><td><span class="badge bg-{{ $l->status->badge() }}">{{ $l->status->label() }}</span></td><td><a href="{{ route('leases.show', $l) }}">View</a></td></tr>
@empty<tr><td colspan="5" class="text-center text-muted py-3">No leases.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
