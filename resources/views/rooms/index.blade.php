@extends('layouts.app')
@section('title', 'Rooms')
@section('content')
<div class="d-flex justify-content-between mb-3"><h3>Rooms</h3>@can('manage-master-data')<a href="{{ route('rooms.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New room</a>@endcan</div>
<form class="row g-2 mb-3" method="GET">
    <div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Room number"></div>
    <div class="col-md-3"><select name="building_id" class="form-select"><option value="">All buildings</option>@foreach ($buildings as $b)<option value="{{ $b->id }}" @selected(request('building_id') == $b->id)>{{ $b->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><select name="type" class="form-select"><option value="">All types</option>@foreach (config('dorm.room_types') as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-md-2"><select name="status" class="form-select"><option value="">Any status</option><option value="vacancy" @selected(request('status') === 'vacancy')>Has vacancy</option><option value="full" @selected(request('status') === 'full')>Full</option><option value="maintenance" @selected(request('status') === 'maintenance')>Maintenance</option></select></div>
    <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
<thead><tr><th>Room</th><th>Type</th><th>Floor</th><th>Beds</th><th>Rate / month</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($rooms as $r)
<tr><td><div class="d-flex align-items-center gap-2">@if ($r->image_path)<img src="{{ asset('storage/' . $r->image_path) }}" alt="" class="rounded" style="width: 48px; height: 48px; object-fit: cover">@else<div class="rounded bg-light text-muted d-flex align-items-center justify-content-center" style="width: 48px; height: 48px"><i class="bi bi-door-closed"></i></div>@endif<a href="{{ route('rooms.show', $r) }}">{{ $r->label() }}</a></div></td><td>{{ ucfirst($r->type) }}</td><td>{{ $r->floor }}</td>
<td>{{ $r->occupants }} / {{ $r->capacity }}</td><td>{{ $r->rate()->format() }}</td>
<td>@if ($r->isUnderMaintenance())<span class="badge bg-warning text-dark">Maintenance</span>@elseif ($r->capacityState()->isFull())<span class="badge bg-danger">Full</span>@else<span class="badge bg-success">{{ $r->capacityState()->available() }} free</span>@endif</td>
<td class="text-end text-nowrap">@can('manage-master-data')
<a class="btn btn-sm btn-outline-primary" href="{{ route('rooms.edit', $r) }}">Edit</a>
<form class="d-inline" method="POST" action="{{ route('rooms.destroy', $r) }}" onsubmit="return confirm('Delete this room?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>@endcan</td></tr>
@empty<tr><td colspan="7" class="text-center text-muted py-4">No rooms found.</td></tr>@endforelse
</tbody></table></div></div>
<div class="mt-3">{{ $rooms->links() }}</div>
@endsection
