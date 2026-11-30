@extends('layouts.app')
@section('title', $invoice->invoice_no)
@section('content')
<div class="d-flex justify-content-between align-items-start mb-3">
    <h3>{{ $invoice->invoice_no }} <span class="badge bg-{{ $invoice->status->badge() }}">{{ $invoice->status->label() }}</span> @if ($invoice->isOverdue())<span class="badge bg-danger">Overdue</span>@endif</h3>
    <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Printable view</a>
</div>
<div class="row g-3">
<div class="col-lg-7">
    <div class="card mb-3"><div class="card-body">
        <p class="mb-1"><strong>Tenant:</strong> {{ $invoice->lease->tenant->fullName() }} · <strong>Room:</strong> {{ $invoice->lease->room->label() }}</p>
        <p class="mb-0"><strong>Period:</strong> {{ $invoice->period->format('F Y') }} · <strong>Due:</strong> {{ $invoice->due_date->format('M d, Y') }}</p>
    </div>
    <table class="table mb-0"><thead><tr><th>Description</th><th class="text-end">Amount</th></tr></thead><tbody>
    @foreach ($invoice->items as $item)<tr><td>{{ $item->description }}</td><td class="text-end">{{ \App\Domain\Money::fromDecimal($item->amount)->format() }}</td></tr>@endforeach
    </tbody><tfoot>
        <tr><th>Total</th><th class="text-end">{{ $invoice->totalMoney()->format() }}</th></tr>
        <tr><td>Paid</td><td class="text-end">{{ $invoice->paidMoney()->format() }}</td></tr>
        <tr><th>Balance</th><th class="text-end">{{ $invoice->balance()->format() }}</th></tr>
    </tfoot></table></div>
    <div class="card"><div class="card-header">Payments</div><table class="table mb-0"><thead><tr><th>Date</th><th>Method</th><th>Reference</th><th class="text-end">Amount</th></tr></thead><tbody>
    @forelse ($invoice->payments as $p)<tr><td>{{ $p->paid_at->format('M d, Y H:i') }}</td><td>{{ $p->methodLabel() }}</td><td>{{ $p->reference }}</td><td class="text-end">{{ \App\Domain\Money::fromDecimal($p->amount)->format() }}</td></tr>
    @empty<tr><td colspan="4" class="text-center text-muted py-3">No payments yet.</td></tr>@endforelse
    </tbody></table></div>
</div>
<div class="col-lg-5">
@if ($invoice->status->isOpen())
    <div class="card mb-3"><div class="card-header">Record payment</div><form method="POST" action="{{ route('payments.store', $invoice) }}" class="card-body">
        @csrf
        <div class="mb-3"><label class="form-label">Method</label>
            <select name="method" id="method" class="form-select" onchange="document.getElementById('cashf').hidden=this.value!=='cash';document.getElementById('reff').hidden=this.value==='cash'">
                @foreach (\App\Domain\Payment\PaymentMethodFactory::all() as $key => $m)<option value="{{ $key }}" @selected(old('method') === $key)>{{ $m->label() }}</option>@endforeach
            </select></div>
        <div class="mb-3"><label class="form-label">Amount (₱)</label><input type="number" step="0.01" min="0.01" max="{{ $invoice->balance()->toDecimal() }}" name="amount" class="form-control" value="{{ old('amount', $invoice->balance()->toDecimal()) }}" required></div>
        <div class="mb-3" id="cashf"><label class="form-label">Cash tendered (optional)</label><input type="number" step="0.01" name="tendered" class="form-control" value="{{ old('tendered') }}"></div>
        <div class="mb-3" id="reff" hidden><label class="form-label">Reference no.</label><input name="reference" class="form-control" value="{{ old('reference') }}"></div>
        <button class="btn btn-success w-100">Record payment</button>
    </form></div>
    @can('void-invoice')
    @if ($invoice->paidMoney()->isZero())
    <form method="POST" action="{{ route('invoices.void', $invoice) }}" class="card card-body border-danger">@csrf
        <label class="form-label text-danger">Void invoice (admin)</label>
        <div class="input-group"><input name="reason" class="form-control" placeholder="Reason" required><button class="btn btn-danger" onclick="return confirm('Void this invoice?')">Void</button></div>
    </form>
    @endif
    @endcan
@elseif ($invoice->void_reason)<div class="alert alert-secondary">Voided: {{ $invoice->void_reason }}</div>@endif
</div></div>
<p class="mt-3"><a href="{{ route('leases.show', $invoice->lease) }}">← Back to lease</a></p>
@endsection
