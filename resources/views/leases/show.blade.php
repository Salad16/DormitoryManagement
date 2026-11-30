@extends('layouts.app')
@section('title', 'Lease #' . $lease->id)
@section('content')
<div class="d-flex justify-content-between align-items-start mb-3">
    <h3>Lease #{{ $lease->id }} <span class="badge bg-{{ $lease->status->badge() }}">{{ $lease->status->label() }}</span></h3>
    <div class="d-flex gap-2">
        @if ($lease->status === \App\Enums\LeaseStatus::Pending)
            <form method="POST" action="{{ route('leases.activate', $lease) }}">@csrf<button class="btn btn-success">Move in (activate)</button></form>
            <form method="POST" action="{{ route('leases.cancel', $lease) }}" onsubmit="return confirm('Cancel this lease?')">@csrf<button class="btn btn-outline-secondary">Cancel</button></form>
        @elseif ($lease->status === \App\Enums\LeaseStatus::Active)
            <a class="btn btn-outline-primary" href="{{ route('invoices.create', ['lease_id' => $lease->id]) }}">Generate invoice</a>
            <form method="POST" action="{{ route('leases.complete', $lease) }}" onsubmit="return confirm('Complete lease and release the bed?')">@csrf<button class="btn btn-primary">Move out (complete)</button></form>
        @endif
    </div>
</div>
<div class="card card-body mb-3"><div class="row g-3">
    <div class="col-md-4"><strong>Tenant</strong><br><a href="{{ route('tenants.show', $lease->tenant) }}">{{ $lease->tenant->fullName() }}</a></div>
    <div class="col-md-4"><strong>Room</strong><br><a href="{{ route('rooms.show', $lease->room) }}">{{ $lease->room->label() }}</a></div>
    <div class="col-md-4"><strong>Term</strong><br>{{ $lease->start_date->format('M d, Y') }} – {{ $lease->end_date->format('M d, Y') }}</div>
    <div class="col-md-4"><strong>Monthly rate</strong><br>{{ $lease->rate()->format() }}</div>
    <div class="col-md-4"><strong>Deposit</strong><br>{{ \App\Domain\Money::fromDecimal($lease->deposit)->format() }}</div>
    <div class="col-md-4"><strong>Outstanding balance</strong><br>{{ $lease->outstandingBalance()->format() }}</div>
    @if ($lease->moved_in_at)<div class="col-md-4"><strong>Moved in</strong><br>{{ $lease->moved_in_at->format('M d, Y H:i') }}</div>@endif
    @if ($lease->ended_at)<div class="col-md-4"><strong>Ended</strong><br>{{ $lease->ended_at->format('M d, Y H:i') }}</div>@endif
    @if ($lease->termination_reason)<div class="col-md-4"><strong>Termination reason</strong><br>{{ $lease->termination_reason }}</div>@endif
</div></div>

@can('terminate-lease')
@if ($lease->status === \App\Enums\LeaseStatus::Active)
<form method="POST" action="{{ route('leases.terminate', $lease) }}" class="card card-body mb-3 border-danger">@csrf
    <label class="form-label text-danger">Terminate lease early (admin)</label>
    <div class="input-group"><input name="reason" class="form-control" placeholder="Reason" required><button class="btn btn-danger" onclick="return confirm('Terminate this lease?')">Terminate</button></div>
</form>
@endif
@endcan

<div class="card"><div class="card-header">Invoices</div><div class="table-responsive"><table class="table mb-0 align-middle">
<thead><tr><th>Invoice</th><th>Period</th><th>Due</th><th class="text-end">Total</th><th class="text-end">Balance</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($lease->invoices->sortByDesc('period') as $i)
<tr><td>{{ $i->invoice_no }}</td><td>{{ $i->period->format('M Y') }}</td><td>{{ $i->due_date->format('M d, Y') }}</td><td class="text-end">{{ $i->totalMoney()->format() }}</td><td class="text-end">{{ $i->balance()->format() }}</td>
<td><span class="badge bg-{{ $i->status->badge() }}">{{ $i->status->label() }}</span> @if ($i->isOverdue())<span class="badge bg-danger">Overdue</span>@endif</td><td><a href="{{ route('invoices.show', $i) }}">View</a></td></tr>
@empty<tr><td colspan="7" class="text-center text-muted py-3">No invoices yet.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
