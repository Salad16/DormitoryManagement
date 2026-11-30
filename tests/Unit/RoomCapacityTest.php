<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Exceptions\RoomFullException;
use App\Domain\Occupancy\RoomCapacity;
use PHPUnit\Framework\TestCase;

/** Business rule: a room can never hold more occupants than its capacity. */
class RoomCapacityTest extends TestCase
{
    public function test_occupy_increases_occupants_until_full(): void
    {
        $room = new RoomCapacity(2);
        $room->occupy();
        $room->occupy();

        $this->assertTrue($room->isFull());
        $this->assertSame(0, $room->available());
    }

    public function test_cannot_occupy_a_full_room(): void
    {
        $room = new RoomCapacity(1, 1);

        $this->expectException(RoomFullException::class);
        $room->occupy();
    }

    public function test_cannot_vacate_an_empty_room(): void
    {
        $room = new RoomCapacity(2);

        $this->expectException(BusinessRuleException::class);
        $room->vacate();
    }

    public function test_constructor_rejects_occupants_above_capacity(): void
    {
        $this->expectException(BusinessRuleException::class);
        new RoomCapacity(2, 3);
    }

    public function test_constructor_rejects_zero_capacity(): void
    {
        $this->expectException(BusinessRuleException::class);
        new RoomCapacity(0);
    }
}
