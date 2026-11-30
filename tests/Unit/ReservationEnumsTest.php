<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\OccupantType;
use App\Enums\ReservationStatus;
use PHPUnit\Framework\TestCase;

class ReservationEnumsTest extends TestCase
{
    public function test_only_pending_requests_can_be_decided_or_cancelled(): void
    {
        $this->assertTrue(ReservationStatus::Pending->canTransitionTo(ReservationStatus::Approved));
        $this->assertTrue(ReservationStatus::Pending->canTransitionTo(ReservationStatus::Rejected));
        $this->assertTrue(ReservationStatus::Pending->canTransitionTo(ReservationStatus::Cancelled));
    }

    public function test_decided_requests_are_final(): void
    {
        foreach ([ReservationStatus::Approved, ReservationStatus::Rejected, ReservationStatus::Cancelled] as $final) {
            $this->assertSame([], $final->allowedTransitions());
            $this->assertFalse($final->canTransitionTo(ReservationStatus::Approved));
        }
    }

    public function test_student_and_teacher_are_asked_for_different_ids(): void
    {
        $this->assertSame('Student number', OccupantType::Student->idLabel());
        $this->assertSame('Employee ID', OccupantType::Teacher->idLabel());
        $this->assertSame('Teacher', OccupantType::from('teacher')->label());
    }
}
