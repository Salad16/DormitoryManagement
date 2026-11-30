<?php

namespace Tests\Feature;

use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Exceptions\InvalidStateTransitionException;
use App\Domain\Exceptions\RoomFullException;
use App\Enums\LeaseStatus;
use App\Models\Room;
use App\Services\BillingService;
use App\Services\LeaseService;

/** The end-to-end transaction: initiate -> activate -> complete / terminate / cancel. */
class LeaseWorkflowTest extends DormTestCase
{
    public function test_activating_a_lease_occupies_a_bed_and_audits(): void
    {
        $room = $this->room(2);
        $lease = $this->activeLease($room);

        $this->assertSame(LeaseStatus::Active, $lease->fresh()->status);
        $this->assertSame(1, $room->fresh()->occupants);
        $this->assertDatabaseHas('audit_logs', ['action' => 'lease.activated']);
    }

    public function test_room_cannot_be_over_reserved(): void
    {
        $room = $this->room(1);
        $this->lease($room);

        $this->expectException(RoomFullException::class);
        $this->lease($room);
    }

    public function test_tenant_cannot_hold_two_open_leases(): void
    {
        $tenant = $this->tenant();
        $this->lease($this->room(), $tenant);

        $this->expectException(BusinessRuleException::class);
        $this->lease($this->room(), $tenant);
    }

    public function test_cannot_lease_a_room_under_maintenance(): void
    {
        $room = $this->room(2, '3000.00', ['status' => Room::STATUS_MAINTENANCE]);

        $this->expectException(BusinessRuleException::class);
        $this->lease($room);
    }

    public function test_inactive_tenant_cannot_lease(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->lease(null, $this->tenant(['is_active' => false]));
    }

    public function test_end_date_must_be_after_start_date(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->lease(null, null, ['start_date' => '2026-05-10', 'end_date' => '2026-05-01']);
    }

    public function test_an_active_lease_cannot_be_activated_again(): void
    {
        $lease = $this->activeLease();

        $this->expectException(InvalidStateTransitionException::class);
        app(LeaseService::class)->activate($lease, $this->admin);
    }

    public function test_cannot_complete_a_lease_with_an_outstanding_balance(): void
    {
        $lease = $this->activeLease();
        app(BillingService::class)->generate($lease, now(), [], $this->admin);

        $this->expectException(BusinessRuleException::class);
        app(LeaseService::class)->complete($lease, $this->admin);
    }

    public function test_completing_a_settled_lease_releases_the_bed(): void
    {
        $room = $this->room(2);
        $lease = $this->activeLease($room);

        app(LeaseService::class)->complete($lease, $this->admin);

        $this->assertSame(LeaseStatus::Completed, $lease->fresh()->status);
        $this->assertSame(0, $room->fresh()->occupants);
    }

    public function test_termination_requires_a_reason_and_releases_the_bed(): void
    {
        $room = $this->room(2);
        $lease = $this->activeLease($room);

        try {
            app(LeaseService::class)->terminate($lease, '  ', $this->admin);
            $this->fail('Expected a reason to be required.');
        } catch (BusinessRuleException) {
        }

        app(LeaseService::class)->terminate($lease, 'Violation of dorm rules', $this->admin);
        $this->assertSame(LeaseStatus::Terminated, $lease->fresh()->status);
        $this->assertSame(0, $room->fresh()->occupants);
    }

    public function test_only_pending_leases_can_be_cancelled(): void
    {
        $lease = $this->activeLease();

        $this->expectException(InvalidStateTransitionException::class);
        app(LeaseService::class)->cancel($lease, $this->admin);
    }

    public function test_room_capacity_cannot_shrink_below_current_occupants(): void
    {
        $room = $this->room(2);
        $this->activeLease($room);
        $this->activeLease($room);

        $this->expectException(BusinessRuleException::class);
        $room->fresh()->resize(1);
    }
}
