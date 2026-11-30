@extends('layouts.app')
@section('title', 'Tenants')
@section('content')
<div class="d-flex justify-content-between mb-3"><h3>Tenants</h3><a href="{{ route('tenants.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Register tenant</a></div>
<form class="row g-2 mb-3" method="GET">
    <div class="col-md-5"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, email or student no."></div>
    <div class="col-md-3"><select name="active" class="form-select"><option value="">Any status</option><option value="1" @selected(request('active') === '1')>Active</option><option value="0" @selected(request('active') === '0')>Inactive</option></select></div>
    <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
<thead><tr><th>Name</th><th>Student no.</th><th>Email</th><th>Phone</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($tenants as $t)
<tr><td><div class="d-flex align-items-center gap-2">@if ($t->profile_image_path)<img src="{{ asset('storage/' . $t->profile_image_path) }}" alt="" class="rounded border" style="width: 40px; height: 40px; object-fit: cover">@else<div class="rounded border bg-light text-muted d-flex align-items-center justify-content-center" style="width: 40px; height: 40px"><i class="bi bi-person"></i></div>@endif<a href="{{ route('tenants.show', $t) }}">{{ $t->fullName() }}</a></div></td><td>{{ $t->student_no }}</td><td>{{ $t->email }}</td><td>{{ $t->phone }}</td>
<td><span class="badge bg-{{ $t->is_active ? 'success' : 'secondary' }}">{{ $t->is_active ? 'Active' : 'Inactive' }}</span></td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('tenants.edit', $t) }}">Edit</a>
@can('manage-master-data')<form class="d-inline" method="POST" action="{{ route('tenants.destroy', $t) }}" onsubmit="return confirm('Delete this tenant?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>@endcan</td></tr>
@empty<tr><td colspan="6" class="text-center text-muted py-4">No tenants found.</td></tr>@endforelse
</tbody></table></div></div>
<div class="mt-3">{{ $tenants->links() }}</div>
@endsection
