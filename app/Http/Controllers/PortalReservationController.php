<?php

namespace App\Http\Controllers;

use App\Enums\LeaseStatus;
use App\Enums\OccupantType;
use App\Http\Controllers\Concerns\HandlesBusinessRules;
use App\Models\ReservationRequest;
use App\Models\Room;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** A signed-in tenant reserving a room remotely. */
class PortalReservationController extends Controller
{
    use HandlesBusinessRules;

    public function __construct(private ReservationService $reservations)
    {
    }

    public function create()
    {
        $tenant = auth()->user()->tenant;
        $rooms = Room::with('building')
            ->withCount(['leases as reserved_count' => fn ($q) => $q->whereIn('status', [LeaseStatus::Pending->value, LeaseStatus::Active->value])])
            ->where('status', Room::STATUS_AVAILABLE)
            ->orderBy('building_id')->orderBy('room_number')->get()
            ->filter(fn (Room $r) => $r->reserved_count < $r->capacity);

        return view('portal.reservations.create', [
            'rooms' => $rooms,
            'types' => OccupantType::cases(),
            'tenant' => $tenant,
            'canReserve' => ! $tenant->hasOpenLease()
                && ! $tenant->reservationRequests()->where('status', 'pending')->exists(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'occupant_type' => ['required', Rule::enum(OccupantType::class)],
            'id_number' => ['required', 'string', 'max:50'],
            'affiliation' => ['nullable', 'string', 'max:150'],
            'room_id' => ['required', 'exists:rooms,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        return $this->attempt(
            fn () => $this->reservations->submit($request->user()->tenant, $data, $request->user()),
            route('portal.index'),
            'Reservation request sent! The dorm office will review it and you will see the result here.'
        );
    }

    public function cancel(Request $request, ReservationRequest $reservation)
    {
        abort_unless($reservation->tenant_id === $request->user()->tenant_id, 404);

        return $this->attempt(
            fn () => $this->reservations->cancel($reservation, $request->user()),
            route('portal.index'),
            'Reservation request cancelled.'
        );
    }
}
