@extends('layouts.app')
@section('title', 'Leases')
@section('content')
<div class="d-flex justify-content-between mb-3"><h3>Leases</h3><a href="{{ route('leases.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New lease</a></div>
<form class="row g-2 mb-3" method="GET">
    <div class="col-md-5"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search tenant"></div>
    <div class="col-md-3"><select name="status" class="form-select"><option value="">Any status</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>@endforeach</select></div>
    <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
<thead><tr><th>#</th><th>Tenant</th><th>Room</th><th>Term</th><th>Rate</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($leases as $l)
<tr><td>{{ $l->id }}</td><td>{{ $l->tenant->fullName() }}</td><td>{{ $l->room->label() }}</td><td>{{ $l->start_date->format('M d, Y') }} – {{ $l->end_date->format('M d, Y') }}</td><td>{{ $l->rate()->format() }}</td>
<td><span class="badge bg-{{ $l->status->badge() }}">{{ $l->status->label() }}</span></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('leases.show', $l) }}">Open</a></td></tr>
@empty<tr><td colspan="7" class="text-center text-muted py-4">No leases found.</td></tr>@endforelse
</tbody></table></div></div>
<div class="mt-3">{{ $leases->links() }}</div>
@endsection
