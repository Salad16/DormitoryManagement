<?php

declare(strict_types=1);

namespace App\Domain\Occupancy;

use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Exceptions\RoomFullException;

/**
 * ENCAPSULATION (protected invariant): 0 <= occupants <= capacity.
 *
 * Both numbers are private. The only way to change occupancy is occupy() /
 * vacate(), which reject any move that would break the invariant. The Room
 * model delegates to this class, so a room can never be over-booked even if a
 * controller or seeder tries to.
 */
final class RoomCapacity
{
    public function __construct(
        private int $capacity,
        private int $occupants = 0,
    ) {
        if ($capacity < 1) {
            throw new BusinessRuleException('A room must have a capacity of at least 1 bed.');
        }
        if ($occupants < 0 || $occupants > $capacity) {
            throw new BusinessRuleException(
                "Occupants ({$occupants}) must be between 0 and the capacity ({$capacity})."
            );
        }
    }

    public function capacity(): int
    {
        return $this->capacity;
    }

    public function occupants(): int
    {
        return $this->occupants;
    }

    public function available(): int
    {
        return $this->capacity - $this->occupants;
    }

    public function isFull(): bool
    {
        return $this->occupants >= $this->capacity;
    }

    public function occupy(): void
    {
        if ($this->isFull()) {
            throw new RoomFullException('The room is already at full capacity.');
        }
        $this->occupants++;
    }

    public function vacate(): void
    {
        if ($this->occupants === 0) {
            throw new BusinessRuleException('The room has no occupants to vacate.');
        }
        $this->occupants--;
    }
}
