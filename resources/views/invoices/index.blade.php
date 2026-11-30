@extends('layouts.app')
@section('title', 'Billing')
@section('content')
<div class="d-flex justify-content-between mb-3"><h3>Billing</h3><a href="{{ route('invoices.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Generate invoice</a></div>
<form class="row g-2 mb-3" method="GET">
    <div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Invoice no. or tenant"></div>
    <div class="col-md-2"><select name="status" class="form-select"><option value="">Any status</option><option value="overdue" @selected(request('status') === 'overdue')>Overdue</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>@endforeach</select></div>
    <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" title="Period from"></div>
    <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" title="Period to"></div>
    <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
<thead><tr><th>Invoice</th><th>Tenant</th><th>Period</th><th>Due</th><th class="text-end">Total</th><th class="text-end">Balance</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($invoices as $i)
<tr><td>{{ $i->invoice_no }}</td><td>{{ $i->lease->tenant->fullName() }}</td><td>{{ $i->period->format('M Y') }}</td><td>{{ $i->due_date->format('M d, Y') }}</td>
<td class="text-end">{{ $i->totalMoney()->format() }}</td><td class="text-end">{{ $i->balance()->format() }}</td>
<td><span class="badge bg-{{ $i->status->badge() }}">{{ $i->status->label() }}</span> @if ($i->isOverdue())<span class="badge bg-danger">Overdue</span>@endif</td>
<td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('invoices.show', $i) }}">Open</a></td></tr>
@empty<tr><td colspan="8" class="text-center text-muted py-4">No invoices found.</td></tr>@endforelse
</tbody></table></div></div>
<div class="mt-3">{{ $invoices->links() }}</div>
@endsection
