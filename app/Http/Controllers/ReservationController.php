<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Concerns\HandlesBusinessRules;
use App\Models\ReservationRequest;
use App\Services\ReservationService;
use Illuminate\Http\Request;

/** Staff / admin approvals: review tenants' self-reservation requests. */
class ReservationController extends Controller
{
    use HandlesBusinessRules;

    public function __construct(private ReservationService $reservations)
    {
    }

    public function index(Request $request)
    {
        $status = $request->input('status', 'pending');   // default view = what needs a decision

        $requests = ReservationRequest::with('tenant', 'room.building')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->type, fn ($q, $t) => $q->where('occupant_type', $t))
            ->when($request->q, fn ($q, $t) => $q->whereHas('tenant', fn ($w) => $w->search($t)))
            ->latest()->paginate(10)->withQueryString();

        return view('reservations.index', ['requests' => $requests, 'status' => $status, 'statuses' => ReservationStatus::cases()]);
    }

    public function show(ReservationRequest $reservation)
    {
        $reservation->load('tenant', 'room.building', 'lease', 'decider');

        return view('reservations.show', compact('reservation'));
    }

    public function approve(Request $request, ReservationRequest $reservation)
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:255'],
            'monthly_rate' => ['nullable', 'numeric', 'min:0'],
            'deposit' => ['nullable', 'numeric', 'min:0'],
        ]);

        return $this->attempt(
            fn () => $this->reservations->approve($reservation, $request->user(), $data['note'] ?? null, $data['monthly_rate'] ?? null, $data['deposit'] ?? null),
            fn (ReservationRequest $r) => route('leases.show', $r->lease_id),
            'Request approved. A pending lease was created: activate it when the tenant moves in.'
        );
    }

    public function reject(Request $request, ReservationRequest $reservation)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return $this->attempt(
            fn () => $this->reservations->reject($reservation, $data['reason'], $request->user()),
            route('reservations.index'),
            'Request rejected.'
        );
    }
}
