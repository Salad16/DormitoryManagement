<?php

namespace App\Services;

use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Exceptions\RoomFullException;
use App\Enums\ReservationStatus;
use App\Models\ReservationRequest;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Self-reservation: a tenant asks for a room remotely; staff/admin approve or reject.
 * Approval hands over to LeaseService, so a request can never bypass the lease rules.
 */
class ReservationService
{
    public function __construct(private AuditLogger $audit, private LeaseService $leases)
    {
    }

    /** @param array{room_id:int|string,occupant_type:string,id_number:string,affiliation?:?string,start_date:string,end_date:string,message?:?string} $data */
    public function submit(Tenant $tenant, array $data, User $actor): ReservationRequest
    {
        return DB::transaction(function () use ($tenant, $data, $actor) {
            $room = Room::findOrFail($data['room_id']);

            if (! $tenant->is_active) {
                throw new BusinessRuleException('Your tenant account is inactive. Please see the dorm office.');
            }
            if ($tenant->hasOpenLease()) {
                throw new BusinessRuleException('You already have a pending or active room assignment.');
            }
            if ($tenant->reservationRequests()->where('status', ReservationStatus::Pending->value)->exists()) {
                throw new BusinessRuleException('You already have a reservation request waiting for review. Cancel it first to send a new one.');
            }
            if ($room->isUnderMaintenance()) {
                throw new BusinessRuleException('That room is under maintenance and cannot be reserved.');
            }
            if ($room->reservedBeds() >= $room->capacity) {
                throw new RoomFullException('That room has no free beds. Please choose another room.');
            }

            if (trim((string) ($data['id_number'] ?? '')) === '') {
                throw new BusinessRuleException('Please enter your student number or employee ID.');
            }

            $start = Carbon::parse($data['start_date'])->startOfDay();
            $end = Carbon::parse($data['end_date'])->startOfDay();
            if ($start->lt(today())) {
                throw new BusinessRuleException('The start date cannot be in the past.');
            }
            if ($end->lte($start)) {
                throw new BusinessRuleException('The end date must be after the start date.');
            }

            $request = ReservationRequest::create([
                'tenant_id' => $tenant->id,
                'room_id' => $room->id,
                'occupant_type' => $data['occupant_type'],
                'id_number' => trim($data['id_number']),
                'affiliation' => $data['affiliation'] ?? null,
                'start_date' => $start,
                'end_date' => $end,
                'message' => $data['message'] ?? null,
            ]);

            $this->audit->record('reservation.submitted', "Reservation request #{$request->id} submitted by {$tenant->fullName()} for {$room->label()}", $request, [], $actor);

            return $request;
        });
    }

    /** Approve: creates a PENDING lease through LeaseService (all lease rules apply). */
    public function approve(ReservationRequest $request, User $actor, ?string $note = null, ?string $monthlyRate = null, ?string $deposit = null): ReservationRequest
    {
        return DB::transaction(function () use ($request, $actor, $note, $monthlyRate, $deposit) {
            $request = ReservationRequest::lockForUpdate()->with('tenant')->findOrFail($request->id);
            $request->transitionTo(ReservationStatus::Approved);

            // Throws (and rolls everything back) if the room filled up or the tenant is no longer eligible.
            $lease = $this->leases->initiate([
                'tenant_id' => $request->tenant_id,
                'room_id' => $request->room_id,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'monthly_rate' => $monthlyRate !== null && $monthlyRate !== '' ? $monthlyRate : null,
                'deposit' => $deposit !== null && $deposit !== '' ? $deposit : 0,
                'notes' => "From reservation request #{$request->id}",
            ], $actor);

            $request->lease_id = $lease->id;
            $request->decision_note = $note ?: null;
            $request->decided_by = $actor->id;
            $request->decided_at = now();
            $request->save();

            $request->tenant->update(['occupant_type' => $request->occupant_type]);

            $this->audit->record('reservation.approved', "Reservation request #{$request->id} approved; lease #{$lease->id} created", $request, [], $actor);

            return $request;
        });
    }

    public function reject(ReservationRequest $request, string $reason, User $actor): ReservationRequest
    {
        if (trim($reason) === '') {
            throw new BusinessRuleException('A reason is required to reject a request.');
        }

        return DB::transaction(function () use ($request, $reason, $actor) {
            $request = ReservationRequest::lockForUpdate()->findOrFail($request->id);
            $request->transitionTo(ReservationStatus::Rejected);
            $request->decision_note = $reason;
            $request->decided_by = $actor->id;
            $request->decided_at = now();
            $request->save();

            $this->audit->record('reservation.rejected', "Reservation request #{$request->id} rejected: {$reason}", $request, [], $actor);

            return $request;
        });
    }

    /** Tenant withdraws their own pending request. */
    public function cancel(ReservationRequest $request, User $actor): ReservationRequest
    {
        return DB::transaction(function () use ($request, $actor) {
            $request = ReservationRequest::lockForUpdate()->findOrFail($request->id);
            $request->transitionTo(ReservationStatus::Cancelled);
            $request->decided_at = now();
            $request->save();

            $this->audit->record('reservation.cancelled', "Reservation request #{$request->id} cancelled by the tenant", $request, [], $actor);

            return $request;
        });
    }
}
