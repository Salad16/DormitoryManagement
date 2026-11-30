@extends('layouts.app')
@section('title', $invoice->invoice_no)
@section('content')
<h3>{{ $invoice->invoice_no }} <span class="badge bg-{{ $invoice->status->badge() }}">{{ $invoice->status->label() }}</span> @if ($invoice->isOverdue())<span class="badge bg-danger">Overdue</span>@endif</h3>
<p class="text-muted">{{ $invoice->lease->room->label() }} · {{ $invoice->period->format('F Y') }} · due {{ $invoice->due_date->format('M d, Y') }}</p>
<div class="row g-3">
<div class="col-lg-7"><div class="card">
    <table class="table mb-0"><thead><tr><th>Description</th><th class="text-end">Amount</th></tr></thead><tbody>
    @foreach ($invoice->items as $item)<tr><td>{{ $item->description }}</td><td class="text-end">{{ \App\Domain\Money::fromDecimal($item->amount)->format() }}</td></tr>@endforeach
    </tbody><tfoot>
        <tr><th>Total</th><th class="text-end">{{ $invoice->totalMoney()->format() }}</th></tr>
        <tr><td>Paid</td><td class="text-end">{{ $invoice->paidMoney()->format() }}</td></tr>
        <tr><th>Balance</th><th class="text-end">{{ $invoice->balance()->format() }}</th></tr>
    </tfoot></table></div></div>
<div class="col-lg-5"><div class="card"><div class="card-header">Payments received</div><table class="table mb-0"><thead><tr><th>Date</th><th>Method</th><th class="text-end">Amount</th></tr></thead><tbody>
    @forelse ($invoice->payments as $p)<tr><td>{{ $p->paid_at->format('M d, Y') }}</td><td>{{ $p->methodLabel() }}</td><td class="text-end">{{ \App\Domain\Money::fromDecimal($p->amount)->format() }}</td></tr>
    @empty<tr><td colspan="3" class="text-center text-muted py-3">No payments yet.</td></tr>@endforelse
</tbody></table></div></div>
</div>
<p class="mt-3"><a href="{{ route('portal.index') }}">← Back</a></p>
@endsection
