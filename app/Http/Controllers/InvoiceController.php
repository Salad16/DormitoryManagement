<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\LeaseStatus;
use App\Http\Controllers\Concerns\HandlesBusinessRules;
use App\Models\Invoice;
use App\Models\Lease;
use App\Services\BillingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    use HandlesBusinessRules;

    public function __construct(private BillingService $billing)
    {
    }

    public function index(Request $request)
    {
        $invoices = Invoice::with('lease.tenant', 'lease.room.building')
            ->search($request->q)
            ->when($request->status === 'overdue', fn ($q) => $q->whereIn('status', ['unpaid', 'partial'])->whereDate('due_date', '<', today()))
            ->when($request->status && $request->status !== 'overdue', fn ($q) => $q->where('status', $request->status))
            ->when($request->from, fn ($q, $d) => $q->whereDate('period', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('period', '<=', $d))
            ->latest('period')->latest('id')->paginate(10)->withQueryString();

        return view('invoices.index', ['invoices' => $invoices, 'statuses' => InvoiceStatus::cases()]);
    }

    public function create(Request $request)
    {
        return view('invoices.create', [
            'leases' => Lease::with('tenant', 'room.building')->where('status', LeaseStatus::Active->value)->get(),
            'selected' => $request->lease_id,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'lease_id' => ['required', 'exists:leases,id'],
            'period' => ['required', 'date_format:Y-m'],
            'water' => ['nullable', 'numeric', 'min:0'],
            'electricity' => ['nullable', 'numeric', 'min:0'],
        ]);

        return $this->attempt(
            fn () => $this->billing->generate(Lease::findOrFail($data['lease_id']), Carbon::createFromFormat('Y-m-d', $data['period'] . '-01'), $request->only('water', 'electricity'), $request->user()),
            fn (Invoice $i) => route('invoices.show', $i),
            'Invoice generated.'
        );
    }

    public function show(Invoice $invoice)
    {
        $invoice->load('items', 'payments.receiver', 'lease.tenant', 'lease.room.building');

        return view('invoices.show', compact('invoice'));
    }

    public function print(Invoice $invoice)
    {
        $invoice->load('items', 'payments', 'lease.tenant', 'lease.room.building');

        return view('invoices.print', compact('invoice'));
    }

    public function void(Request $request, Invoice $invoice)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return $this->attempt(fn () => $this->billing->void($invoice, $data['reason'], $request->user()), route('invoices.show', $invoice), 'Invoice voided.');
    }
}
