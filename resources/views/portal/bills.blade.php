@extends('layouts.app')
@section('title', 'My bills')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h3 class="mb-1">My bills</h3><p class="text-muted mb-0">View your dormitory invoices, balances, and bill details.</p></div>
    <a href="{{ route('portal.index') }}" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Back to portal</a>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Invoice</th><th>Room</th><th>Period</th><th>Due</th><th class="text-end">Total</th><th class="text-end">Balance</th><th>Status</th><th></th></tr></thead>
    <tbody>
        @forelse ($invoices as $invoice)
            <tr>
                <td>{{ $invoice->invoice_no }}</td>
                <td>{{ $invoice->lease->room->label() }}</td>
                <td>{{ $invoice->period->format('M Y') }}</td>
                <td>{{ $invoice->due_date->format('M d, Y') }}</td>
                <td class="text-end">{{ $invoice->totalMoney()->format() }}</td>
                <td class="text-end">{{ $invoice->balance()->format() }}</td>
                <td><span class="badge bg-{{ $invoice->status->badge() }}">{{ $invoice->status->label() }}</span>@if ($invoice->isOverdue()) <span class="badge bg-danger">Overdue</span>@endif</td>
                <td class="text-end"><a href="{{ route('portal.invoice', $invoice) }}" class="btn btn-sm btn-outline-primary">View</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted py-4">You do not have any bills yet.</td></tr>
        @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $invoices->links() }}</div>
@endsection
