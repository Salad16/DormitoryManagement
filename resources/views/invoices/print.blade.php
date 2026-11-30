@extends('layouts.print')
@section('title', $invoice->invoice_no)
@section('content')
<h3>Dormly — Statement of Account</h3>
<p><strong>Invoice:</strong> {{ $invoice->invoice_no }} &nbsp; <strong>Status:</strong> {{ $invoice->status->label() }}<br>
<strong>Tenant:</strong> {{ $invoice->lease->tenant->fullName() }} &nbsp; <strong>Room:</strong> {{ $invoice->lease->room->label() }}<br>
<strong>Period:</strong> {{ $invoice->period->format('F Y') }} &nbsp; <strong>Due:</strong> {{ $invoice->due_date->format('M d, Y') }}</p>
<table class="table table-bordered"><thead><tr><th>Description</th><th class="text-end">Amount</th></tr></thead><tbody>
@foreach ($invoice->items as $item)<tr><td>{{ $item->description }}</td><td class="text-end">{{ \App\Domain\Money::fromDecimal($item->amount)->format() }}</td></tr>@endforeach
</tbody><tfoot><tr><th>Total</th><th class="text-end">{{ $invoice->totalMoney()->format() }}</th></tr><tr><td>Paid</td><td class="text-end">{{ $invoice->paidMoney()->format() }}</td></tr><tr><th>Balance</th><th class="text-end">{{ $invoice->balance()->format() }}</th></tr></tfoot></table>
<p class="text-muted small">Printed {{ now()->format('M d, Y H:i') }}</p>
@endsection
