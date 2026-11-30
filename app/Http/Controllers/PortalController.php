<?php

namespace App\Http\Controllers;

use App\Domain\Money;
use App\Enums\InvoiceStatus;
use App\Enums\LeaseStatus;
use App\Models\Invoice;

/** Read-only self-service area for a signed-in tenant. Every query is scoped to their own tenant_id. */
class PortalController extends Controller
{
    public function index()
    {
        $tenant = auth()->user()->tenant;

        $lease = $tenant->leases()->with('room.building')
            ->whereIn('status', [LeaseStatus::Active->value, LeaseStatus::Pending->value])->latest()->first();

        $own = Invoice::whereHas('lease', fn ($q) => $q->where('tenant_id', $tenant->id));

        $due = Money::zero();
        foreach ((clone $own)->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])->get() as $invoice) {
            $due = $due->add($invoice->balance());
        }

        return view('portal.index', [
            'requests' => $tenant->reservationRequests()->with('room.building')->latest()->get(),
            'canReserve' => ! $tenant->hasOpenLease()
                && ! $tenant->reservationRequests()->where('status', 'pending')->exists(),
            'tenant' => $tenant,
            'lease' => $lease,
            'totalDue' => $due,
            'invoices' => (clone $own)->with('lease.room.building')->latest('period')->latest('id')->paginate(8),
        ]);
    }

    public function invoice(Invoice $invoice)
    {
        $invoice->load('items', 'payments', 'lease.room.building', 'lease.tenant');
        abort_unless($invoice->lease->tenant_id === auth()->user()->tenant_id, 404);

        return view('portal.invoice', compact('invoice'));
    }

    public function bills()
    {
        $invoices = Invoice::whereHas('lease', fn ($query) => $query->where('tenant_id', auth()->user()->tenant_id))
            ->with('lease.room.building')
            ->latest('period')->latest('id')->paginate(15);

        return view('portal.bills', compact('invoices'));
    }
}
