@extends('layouts.app')
@section('title', 'Audit trail')
@section('content')
<h3 class="mb-3">Audit trail</h3>
<form class="row g-2 mb-3" method="GET">
    <div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search description"></div>
    <div class="col-md-2"><select name="action" class="form-select"><option value="">All events</option>@foreach (['auth', 'user', 'building', 'room', 'tenant', 'lease', 'invoice', 'payment'] as $a)<option value="{{ $a }}" @selected(request('action') === $a)>{{ ucfirst($a) }}</option>@endforeach</select></div>
    <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
    <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
    <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-sm table-hover mb-0">
<thead><tr><th>When</th><th>User</th><th>Event</th><th>Description</th></tr></thead><tbody>
@forelse ($logs as $log)<tr><td class="text-nowrap">{{ $log->created_at->format('M d, Y H:i') }}</td><td>{{ $log->user?->name ?? 'system' }}</td><td><code>{{ $log->action }}</code></td><td>{{ $log->description }}</td></tr>
@empty<tr><td colspan="4" class="text-center text-muted py-3">No entries.</td></tr>@endforelse
</tbody></table></div></div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
