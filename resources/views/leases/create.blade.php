@extends('layouts.app')
@section('title', 'New lease')
@section('content')
<h3 class="mb-3">New lease</h3>
<form method="POST" action="{{ route('leases.store') }}" class="card card-body">
    @csrf
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Tenant</label><select name="tenant_id" class="form-select" required><option value="">Select…</option>@foreach ($tenants as $t)<option value="{{ $t->id }}" @selected(old('tenant_id', request('tenant_id')) == $t->id)>{{ $t->fullName() }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label" for="lease-room">Room</label><select id="lease-room" name="room_id" class="form-select" required><option value="">Select…</option>@foreach ($rooms as $r)<option value="{{ $r->id }}" data-rate="{{ $r->monthly_rate }}" @selected(old('room_id') == $r->id)>{{ $r->label() }} ({{ $r->occupants }}/{{ $r->capacity }} beds, {{ $r->rate()->format() }})</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label">Start date</label><input type="date" name="start_date" class="form-control" value="{{ old('start_date', now()->toDateString()) }}" required></div>
        <div class="col-md-3"><label class="form-label">End date</label><input type="date" name="end_date" class="form-control" value="{{ old('end_date', now()->addMonths(5)->toDateString()) }}" required></div>
        <div class="col-md-3"><label class="form-label" for="monthly-rate">Monthly rate (₱)</label><input type="number" step="0.01" min="0" name="monthly_rate" id="monthly-rate" class="form-control" value="{{ old('monthly_rate') }}" readonly></div>
        <div class="col-md-3"><label class="form-label">Deposit (₱)</label><input type="number" step="0.01" min="0" name="deposit" class="form-control" value="{{ old('deposit', 0) }}"></div>
        <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea></div>
    </div>
    <div class="mt-3"><button class="btn btn-primary">Create lease</button> <a href="{{ route('leases.index') }}" class="btn btn-link">Cancel</a></div>
</form>
<script>
    const roomSelect = document.getElementById('lease-room');
    const monthlyRateInput = document.getElementById('monthly-rate');

    roomSelect.addEventListener('change', () => {
        monthlyRateInput.value = roomSelect.selectedOptions[0]?.dataset.rate ?? '';
    });

    if (! monthlyRateInput.value && roomSelect.value) {
        monthlyRateInput.value = roomSelect.selectedOptions[0]?.dataset.rate ?? '';
    }
</script>
@endsection
