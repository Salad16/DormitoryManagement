@extends('layouts.app')
@section('title', 'Users')
@section('content')
<div class="d-flex justify-content-between mb-3"><h3>Users</h3><a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New user</a></div>
<form class="row g-2 mb-3" method="GET">
    <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name or email"></div>
    <div class="col-md-3"><select name="role" class="form-select"><option value="">All roles</option>@foreach (\App\Enums\UserRole::cases() as $r)<option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>@endforeach</select></div>
    <div class="col-md-3"><select name="active" class="form-select"><option value="">Any status</option><option value="1" @selected(request('active') === '1')>Active</option><option value="0" @selected(request('active') === '0')>Inactive</option></select></div>
    <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
<thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($users as $u)
<tr><td>{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->role->label() }}</td>
<td><span class="badge bg-{{ $u->is_active ? 'success' : 'secondary' }}">{{ $u->is_active ? 'Active' : 'Inactive' }}</span></td>
<td class="text-end text-nowrap">
    <a class="btn btn-sm btn-outline-primary" href="{{ route('users.edit', $u) }}">Edit</a>
    @if ($u->id !== auth()->id())
    <form class="d-inline" method="POST" action="{{ route('users.toggle', $u) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-{{ $u->is_active ? 'danger' : 'success' }}">{{ $u->is_active ? 'Deactivate' : 'Activate' }}</button></form>
    @endif
</td></tr>
@empty<tr><td colspan="5" class="text-center text-muted py-4">No users found.</td></tr>@endforelse
</tbody></table></div></div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
