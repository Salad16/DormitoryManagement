@extends('layouts.app')
@section('title', 'Generate invoice')
@section('content')
<h3 class="mb-3">Generate monthly invoice</h3>
<form method="POST" action="{{ route('invoices.store') }}" class="card card-body">
    @csrf
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Active lease</label><select name="lease_id" class="form-select" required><option value="">Select…</option>@foreach ($leases as $l)<option value="{{ $l->id }}" @selected(old('lease_id', $selected) == $l->id)>#{{ $l->id }} · {{ $l->tenant->fullName() }} · {{ $l->room->label() }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Billing month</label><input type="month" name="period" class="form-control" value="{{ old('period', now()->format('Y-m')) }}" required></div>
        @foreach (config('dorm.utilities') as $key => $u)
        <div class="col-md-6"><label class="form-label">{{ $u['label'] }} consumption ({{ $u['unit'] }})</label><input type="number" step="0.01" min="0" name="{{ $key }}" class="form-control" value="{{ old($key) }}"><div class="form-text">Rate: ₱{{ $u['rate'] }} per {{ $u['unit'] }}</div></div>
        @endforeach
    </div>
    <p class="text-muted small mt-3 mb-0">Rent is prorated for partial months. Late fees on earlier overdue invoices are added automatically.</p>
    <div class="mt-3"><button class="btn btn-primary">Generate</button> <a href="{{ route('invoices.index') }}" class="btn btn-link">Cancel</a></div>
</form>
@endsection
