<?php

namespace App\Http\Controllers;

use App\Domain\Money;
use App\Enums\InvoiceStatus;
use App\Enums\LeaseStatus;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;

class DashboardController extends Controller
{
    public function __invoke()
    {
        if (auth()->user()->isTenant()) {
            return redirect()->route('portal.index');
        }

        $beds = (int) Room::sum('capacity');
        $occupied = (int) Room::sum('occupants');

        $receivable = Money::zero();
        foreach (Invoice::whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])->get() as $invoice) {
            $receivable = $receivable->add($invoice->balance());
        }

        $matrix = Room::with(['building', 'leases' => fn ($q) => $q->where('status', LeaseStatus::Active->value)->with('tenant')])
            ->orderBy('building_id')->orderBy('floor')->orderBy('room_number')->get()
            ->groupBy(fn (Room $r) => $r->building->name . ' · Floor ' . $r->floor);

        return view('dashboard.index', [
            'matrix' => $matrix,
            'occupancyPct' => $beds > 0 ? (int) round($occupied / $beds * 100) : 0,
            'availableRooms' => Room::where('status', Room::STATUS_AVAILABLE)->whereColumn('occupants', '<', 'capacity')->count(),
            'beds' => $beds,
            'occupied' => $occupied,
            'activeLeases' => Lease::where('status', LeaseStatus::Active->value)->count(),
            'pendingLeases' => Lease::where('status', LeaseStatus::Pending->value)->count(),
            'tenants' => Tenant::where('is_active', true)->count(),
            'pendingReservations' => \App\Models\ReservationRequest::where('status', 'pending')->count(),
            'overdue' => Invoice::whereIn('status', ['unpaid', 'partial'])->whereDate('due_date', '<', today())->count(),
            'receivable' => $receivable,
            'collectedThisMonth' => Money::fromCents((int) round(Payment::where('paid_at', '>=', now()->startOfMonth())->sum('amount') * 100)),
            'recent' => auth()->user()->isAdmin() ? AuditLog::with('user')->latest()->limit(8)->get() : collect(),
        ]);
    }
}
