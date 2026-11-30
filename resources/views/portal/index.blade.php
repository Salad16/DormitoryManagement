@extends('layouts.app')
@section('title', 'My room & bills')
@section('content')
<h3 class="mb-1">Hello, {{ $tenant->first_name }}!</h3>
<p class="text-muted">Here is your room and billing summary.</p>

<div class="card mb-4 dorm-rules-card">
    <div class="card-header d-flex align-items-center justify-content-between gap-2">
        <span class="d-flex align-items-center gap-2"><i class="bi bi-exclamation-triangle-fill"></i> Dormly rules and regulations</span>
        <button class="btn btn-sm btn-outline-light" type="button" data-bs-toggle="collapse" data-bs-target="#dormRulesContent" aria-expanded="true" aria-controls="dormRulesContent" aria-label="Collapse rules"><i class="bi bi-chevron-up"></i></button>
    </div>
    <div class="collapse show" id="dormRulesContent"><div class="card-body">
        <p class="text-muted mb-3">Please follow these guidelines to help keep Dormly safe, comfortable, and welcoming for everyone.</p>
        <ul class="mb-0 ps-3">
            <li class="mb-2"><strong>Observe the 10:00 p.m. curfew.</strong> Return to the dormitory by 10:00 p.m. each night.</li>
            <li class="mb-2"><strong>Respect quiet hours</strong> and keep noise at a considerate level, especially at night.</li>
            <li class="mb-2"><strong>Keep rooms and shared spaces clean.</strong> Dispose of rubbish properly and leave common areas ready for others.</li>
            <li class="mb-2"><strong>Respect other residents.</strong> Harassment, bullying, and damaging or taking another person’s belongings are not acceptable.</li>
            <li class="mb-2"><strong>Look after the property.</strong> Report maintenance issues or safety concerns to dorm staff promptly.</li>
            <li class="mb-2"><strong>Follow visitor and building safety procedures</strong> provided by dorm staff, and do not share keys or access credentials.</li>
            <li><strong>Keep account and payment information up to date</strong> and contact the dorm office if you need help.</li>
        </ul>
    </div></div>
</div>
<style>
    .dorm-rules-card{overflow:hidden;border-color:#c7d2ee;background:linear-gradient(125deg,#eff4ff 0%,#fff 72%)}
    .dorm-rules-card .card-header{border:0;color:#fff;background:linear-gradient(115deg,#172e6e,#3157ad)}
    .dorm-rules-card .card-header i{color:#dbeafe}
</style>

<div class="row g-3 mb-4">
    <div class="col-md-6"><div class="card h-100"><div class="card-body d-flex gap-3 align-items-center">
        <div class="stat-icon g-blue"><i class="bi bi-door-open"></i></div>
        <div>
            <div class="text-muted small">My room</div>
            @if ($lease)
                <div class="fs-5 fw-semibold">{{ $lease->room->label() }}</div>
                <div class="small">{{ $lease->start_date->format('M d, Y') }} – {{ $lease->end_date->format('M d, Y') }} · <span class="badge bg-{{ $lease->status->badge() }}">{{ $lease->status->label() }}</span></div>
                <div class="small text-muted">Monthly rate {{ $lease->rate()->format() }}</div>
            @else
                <div class="fs-6">No active room yet. Please visit the dorm office.</div>
            @endif
        </div>
    </div></div></div>
    <div class="col-md-6"><div class="card h-100"><div class="card-body d-flex gap-3 align-items-center">
        <div class="stat-icon {{ $totalDue->isPositive() ? 'g-orange' : 'g-sky' }}"><i class="bi bi-wallet2"></i></div>
        <div class="flex-grow-1"><div class="text-muted small">Total amount due</div><div class="fs-3 fw-bold">{{ $totalDue->format() }}</div>
        <div class="small text-muted">Pay at the dorm office (cash, bank transfer or e-wallet).</div></div>
        <a href="{{ route('portal.bills') }}" class="btn btn-outline-primary ms-auto flex-shrink-0"><i class="bi bi-eye me-1"></i>View bills</a>
    </div></div></div>
</div>



<div class="card mb-4"><div class="card-header d-flex justify-content-between align-items-center">My reservation requests
    @if ($canReserve)<a href="{{ route('portal.reserve.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-calendar2-plus"></i> Reserve a room</a>@endif</div>
<div class="table-responsive"><table class="table mb-0 align-middle">
<thead><tr><th>Sent</th><th>Room</th><th>I am</th><th>Dates</th><th>Status</th><th>Staff note</th><th></th></tr></thead><tbody>
@forelse ($requests as $r)
<tr><td>{{ $r->created_at->format('M d, Y') }}</td><td>{{ $r->room->label() }}</td><td>{{ $r->occupant_type->label() }}</td><td>{{ $r->start_date->format('M d') }} – {{ $r->end_date->format('M d, Y') }}</td>
<td><span class="badge bg-{{ $r->status->badge() }}">{{ $r->status->label() }}</span></td><td class="small">{{ $r->decision_note }}</td>
<td class="text-end">@if ($r->status === \App\Enums\ReservationStatus::Pending)<form method="POST" action="{{ route('portal.reservations.cancel', $r) }}" onsubmit="return confirm('Cancel this request?')">@csrf<button class="btn btn-sm btn-outline-secondary">Cancel</button></form>@endif</td></tr>
@empty<tr><td colspan="7" class="text-center text-muted py-3">No requests yet.</td></tr>@endforelse
</tbody></table></div></div>

<div class="card" id="my-invoices"><div class="card-header">My invoices</div><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
<thead><tr><th>Invoice</th><th>Period</th><th>Due</th><th class="text-end">Total</th><th class="text-end">Balance</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($invoices as $i)
<tr><td>{{ $i->invoice_no }}</td><td>{{ $i->period->format('M Y') }}</td><td>{{ $i->due_date->format('M d, Y') }}</td><td class="text-end">{{ $i->totalMoney()->format() }}</td><td class="text-end">{{ $i->balance()->format() }}</td>
<td><span class="badge bg-{{ $i->status->badge() }}">{{ $i->status->label() }}</span> @if ($i->isOverdue())<span class="badge bg-danger">Overdue</span>@endif</td>
<td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('portal.invoice', $i) }}">View</a></td></tr>
@empty<tr><td colspan="7" class="text-center text-muted py-4">No invoices yet.</td></tr>@endforelse
</tbody></table></div></div>
<div class="mt-3">{{ $invoices->links() }}</div>
@endsection
