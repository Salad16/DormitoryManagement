<?php

namespace App\Services;

use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Exceptions\RoomFullException;
use App\Enums\LeaseStatus;
use App\Models\Lease;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * End-to-end transaction: lease (room assignment) life cycle.
 *
 *   initiate -> activate (move in) -> complete (move out)
 *                                  \-> terminate
 *   initiate -> cancel
 */
class LeaseService
{
    public function __construct(private AuditLogger $audit)
    {
    }

    /** Reserve a bed for a tenant. Creates a PENDING lease. */
    public function initiate(array $data, User $actor): Lease
    {
        return DB::transaction(function () use ($data, $actor) {
            $room = Room::lockForUpdate()->findOrFail($data['room_id']);
            $tenant = Tenant::findOrFail($data['tenant_id']);

            if (! $tenant->is_active) {
                throw new BusinessRuleException('This tenant account is inactive.');
            }
            if ($tenant->hasOpenLease()) {
                throw new BusinessRuleException('This tenant already has a pending or active lease.');
            }
            if ($room->isUnderMaintenance()) {
                throw new BusinessRuleException('This room is under maintenance and cannot be leased.');
            }
            if ($room->reservedBeds() >= $room->capacity) {
                throw new RoomFullException('Every bed in this room is already reserved or occupied.');
            }

            $start = Carbon::parse($data['start_date'])->startOfDay();
            $end = Carbon::parse($data['end_date'])->startOfDay();
            if ($end->lte($start)) {
                throw new BusinessRuleException('The lease end date must be after the start date.');
            }

            $lease = Lease::create([
                'tenant_id' => $tenant->id,
                'room_id' => $room->id,
                'start_date' => $start,
                'end_date' => $end,
                'monthly_rate' => $data['monthly_rate'] ?? $room->monthly_rate,
                'deposit' => $data['deposit'] ?? 0,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->audit->record('lease.initiated', "Lease #{$lease->id} created for {$tenant->fullName()} in {$room->label()}", $lease, [], $actor);

            return $lease;
        });
    }

    /** Move-in: PENDING -> ACTIVE and occupy a bed. */
    public function activate(Lease $lease, User $actor): Lease
    {
        return DB::transaction(function () use ($lease, $actor) {
            $lease = Lease::lockForUpdate()->findOrFail($lease->id);
            $room = Room::lockForUpdate()->findOrFail($lease->room_id);

            if ($room->isUnderMaintenance()) {
                throw new BusinessRuleException('The room is under maintenance; the tenant cannot move in.');
            }

            $lease->transitionTo(LeaseStatus::Active);   // validates the state machine
            $room->occupy();                             // validates capacity
            $lease->moved_in_at = now();

            $room->save();
            $lease->save();
            $this->audit->record('lease.activated', "Lease #{$lease->id} activated (tenant moved in)", $lease, [], $actor);

            return $lease;
        });
    }

    /** Move-out: ACTIVE -> COMPLETED. Not allowed while invoices are unsettled. */
    public function complete(Lease $lease, User $actor): Lease
    {
        return DB::transaction(function () use ($lease, $actor) {
            $lease = Lease::lockForUpdate()->findOrFail($lease->id);
            $room = Room::lockForUpdate()->findOrFail($lease->room_id);

            $balance = $lease->outstandingBalance();
            if ($balance->isPositive()) {
                throw new BusinessRuleException('Cannot complete the lease: outstanding balance of ' . $balance->format() . ' must be settled first.');
            }

            $lease->transitionTo(LeaseStatus::Completed);
            $room->vacate();
            $lease->ended_at = now();

            $room->save();
            $lease->save();
            $this->audit->record('lease.completed', "Lease #{$lease->id} completed (tenant moved out)", $lease, [], $actor);

            return $lease;
        });
    }

    /** Early termination (admin only, enforced by the 'terminate-lease' gate). */
    public function terminate(Lease $lease, string $reason, User $actor): Lease
    {
        if (trim($reason) === '') {
            throw new BusinessRuleException('A termination reason is required.');
        }

        return DB::transaction(function () use ($lease, $reason, $actor) {
            $lease = Lease::lockForUpdate()->findOrFail($lease->id);
            $room = Room::lockForUpdate()->findOrFail($lease->room_id);

            $lease->transitionTo(LeaseStatus::Terminated);
            $room->vacate();
            $lease->ended_at = now();
            $lease->termination_reason = $reason;

            $room->save();
            $lease->save();
            $this->audit->record('lease.terminated', "Lease #{$lease->id} terminated: {$reason}", $lease, [], $actor);

            return $lease;
        });
    }

    /** Cancel a reservation that never started. */
    public function cancel(Lease $lease, User $actor): Lease
    {
        return DB::transaction(function () use ($lease, $actor) {
            $lease = Lease::lockForUpdate()->findOrFail($lease->id);
            $lease->transitionTo(LeaseStatus::Cancelled);
            $lease->ended_at = now();
            $lease->save();
            $this->audit->record('lease.cancelled', "Lease #{$lease->id} cancelled before move-in", $lease, [], $actor);

            return $lease;
        });
    }
}
