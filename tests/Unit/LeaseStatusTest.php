<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\LeaseStatus;
use PHPUnit\Framework\TestCase;

class LeaseStatusTest extends TestCase
{
    public function test_valid_transitions(): void
    {
        $this->assertTrue(LeaseStatus::Pending->canTransitionTo(LeaseStatus::Active));
        $this->assertTrue(LeaseStatus::Pending->canTransitionTo(LeaseStatus::Cancelled));
        $this->assertTrue(LeaseStatus::Active->canTransitionTo(LeaseStatus::Completed));
        $this->assertTrue(LeaseStatus::Active->canTransitionTo(LeaseStatus::Terminated));
    }

    public function test_invalid_transitions(): void
    {
        $this->assertFalse(LeaseStatus::Pending->canTransitionTo(LeaseStatus::Completed));
        $this->assertFalse(LeaseStatus::Active->canTransitionTo(LeaseStatus::Pending));
        $this->assertFalse(LeaseStatus::Active->canTransitionTo(LeaseStatus::Cancelled));
    }

    public function test_final_states_allow_nothing(): void
    {
        foreach ([LeaseStatus::Completed, LeaseStatus::Terminated, LeaseStatus::Cancelled] as $final) {
            $this->assertSame([], $final->allowedTransitions());
        }
    }
}
