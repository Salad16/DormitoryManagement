<?php

namespace Tests\Feature;

use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Exceptions\InvalidStateTransitionException;
use App\Domain\Exceptions\RoomFullException;
use App\Enums\LeaseStatus;
use App\Enums\OccupantType;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\ReservationRequest;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ReservationService;

/** Tenant self-reservation (student / teacher) and staff approval. */
class ReservationTest extends DormTestCase
{
    private function tenantUser(?Tenant $tenant = null): User
    {
        $tenant ??= $this->tenant();

        return User::factory()->create(['role' => UserRole::Tenant, 'tenant_id' => $tenant->id, 'email' => $tenant->email]);
    }

    private function payload(Room $room, array $overrides = []): array
    {
        return $overrides + [
            'room_id' => $room->id, 'occupant_type' => 'student', 'id_number' => '2026-0001', 'affiliation' => 'BSCS',
            'start_date' => now()->addDays(3)->toDateString(), 'end_date' => now()->addMonths(5)->toDateString(),
        ];
    }

    private function submit(?Tenant $tenant = null, ?Room $room = null, array $overrides = []): ReservationRequest
    {
        $user = $this->tenantUser($tenant);

        return app(ReservationService::class)->submit($user->tenant, $this->payload($room ?? $this->room(), $overrides), $user);
    }

    public function test_student_submits_a_pending_request(): void
    {
        $request = $this->submit();

        $this->assertSame(ReservationStatus::Pending, $request->fresh()->status);
        $this->assertSame(OccupantType::Student, $request->fresh()->occupant_type);
        $this->assertDatabaseHas('audit_logs', ['action' => 'reservation.submitted']);
    }

    public function test_teacher_submits_with_an_employee_id(): void
    {
        $request = $this->submit(null, null, ['occupant_type' => 'teacher', 'id_number' => 'EMP-77']);

        $this->assertSame(OccupantType::Teacher, $request->fresh()->occupant_type);
        $this->assertSame('EMP-77', $request->id_number);
    }

    public function test_tenant_can_submit_through_the_portal_form(): void
    {
        $user = $this->tenantUser();
        $room = $this->room();

        $this->actingAs($user)->post('/portal/reserve', $this->payload($room))->assertRedirect('/portal');

        $this->assertDatabaseHas('reservation_requests', ['tenant_id' => $user->tenant_id, 'room_id' => $room->id, 'status' => 'pending']);
    }

    public function test_type_must_be_student_or_teacher(): void
    {
        $user = $this->tenantUser();

        $this->actingAs($user)->post('/portal/reserve', $this->payload($this->room(), ['occupant_type' => 'visitor']))
            ->assertSessionHasErrors('occupant_type');
    }

    public function test_only_one_pending_request_per_tenant(): void
    {
        $user = $this->tenantUser();
        $service = app(ReservationService::class);
        $service->submit($user->tenant, $this->payload($this->room()), $user);

        $this->expectException(BusinessRuleException::class);
        $service->submit($user->tenant, $this->payload($this->room()), $user);
    }

    public function test_tenant_with_an_open_lease_cannot_request_another_room(): void
    {
        $tenant = $this->tenant();
        $this->lease(null, $tenant);

        $this->expectException(BusinessRuleException::class);
        $this->submit($tenant);
    }

    public function test_full_room_cannot_be_requested(): void
    {
        $room = $this->room(1);
        $this->lease($room);

        $this->expectException(RoomFullException::class);
        $this->submit(null, $room);
    }

    public function test_room_under_maintenance_cannot_be_requested(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->submit(null, $this->room(2, '3000.00', ['status' => Room::STATUS_MAINTENANCE]));
    }

    public function test_start_date_cannot_be_in_the_past(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->submit(null, null, ['start_date' => now()->subDay()->toDateString()]);
    }

    public function test_approval_creates_a_pending_lease_and_records_the_type(): void
    {
        $tenant = $this->tenant();
        $request = $this->submit($tenant, null, ['occupant_type' => 'teacher', 'id_number' => 'EMP-1']);

        app(ReservationService::class)->approve($request, $this->admin, 'Welcome!');

        $request = $request->fresh();
        $this->assertSame(ReservationStatus::Approved, $request->status);
        $this->assertNotNull($request->lease_id);
        $this->assertSame(LeaseStatus::Pending, $request->lease->status);
        $this->assertSame($tenant->id, $request->lease->tenant_id);
        $this->assertSame(OccupantType::Teacher, $tenant->fresh()->occupant_type);
        $this->assertSame($this->admin->id, $request->decided_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'reservation.approved']);
    }

    public function test_approval_fails_and_stays_pending_if_the_room_filled_up_meanwhile(): void
    {
        $room = $this->room(1);
        $request = $this->submit(null, $room);
        $this->lease($room); // someone else takes the last bed

        try {
            app(ReservationService::class)->approve($request, $this->admin);
            $this->fail('Approval should have been refused.');
        } catch (RoomFullException) {
        }

        $this->assertSame(ReservationStatus::Pending, $request->fresh()->status);
        $this->assertNull($request->fresh()->lease_id);
    }

    public function test_rejection_needs_a_reason_and_creates_no_lease(): void
    {
        $request = $this->submit();

        try {
            app(ReservationService::class)->reject($request, ' ', $this->admin);
            $this->fail('A reason is required.');
        } catch (BusinessRuleException) {
        }

        app(ReservationService::class)->reject($request, 'Room reserved for staff', $this->admin);
        $this->assertSame(ReservationStatus::Rejected, $request->fresh()->status);
        $this->assertSame('Room reserved for staff', $request->fresh()->decision_note);
        $this->assertDatabaseCount('leases', 0);
    }

    public function test_a_decided_request_cannot_be_decided_again(): void
    {
        $request = $this->submit();
        app(ReservationService::class)->reject($request, 'No', $this->admin);

        $this->expectException(InvalidStateTransitionException::class);
        app(ReservationService::class)->approve($request, $this->admin);
    }

    public function test_tenant_can_cancel_only_their_own_pending_request(): void
    {
        $mine = $this->tenantUser();
        $mineReq = app(ReservationService::class)->submit($mine->tenant, $this->payload($this->room()), $mine);
        $other = $this->tenantUser();
        $otherReq = app(ReservationService::class)->submit($other->tenant, $this->payload($this->room()), $other);

        $this->actingAs($mine)->post("/portal/reservations/{$otherReq->id}/cancel")->assertNotFound();
        $this->actingAs($mine)->post("/portal/reservations/{$mineReq->id}/cancel")->assertRedirect('/portal');
        $this->assertSame(ReservationStatus::Cancelled, $mineReq->fresh()->status);
    }

    public function test_staff_and_admin_can_review_but_tenants_cannot(): void
    {
        $request = $this->submit();
        $staff = User::factory()->create();

        $this->actingAs($staff)->get('/reservations')->assertOk();
        $this->actingAs($this->admin)->get("/reservations/{$request->id}")->assertOk();
        $this->actingAs($this->tenantUser())->get('/reservations')->assertForbidden();
        $this->actingAs($this->tenantUser())->post("/reservations/{$request->id}/approve")->assertForbidden();
    }

    public function test_staff_can_approve_through_the_web_form(): void
    {
        $request = $this->submit();

        $this->actingAs(User::factory()->create())->post("/reservations/{$request->id}/approve", ['note' => 'ok'])
            ->assertRedirect();

        $this->assertSame(ReservationStatus::Approved, $request->fresh()->status);
    }

    public function test_staff_cannot_use_the_tenant_reservation_form(): void
    {
        $this->actingAs(User::factory()->create())->get('/portal/reserve')->assertForbidden();
    }
}
