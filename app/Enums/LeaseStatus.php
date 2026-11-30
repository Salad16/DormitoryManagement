<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The lease life cycle as an explicit state machine:
 *
 *   pending --> active --> completed
 *      |           \-----> terminated
 *      \--> cancelled
 *
 * completed / terminated / cancelled are final.
 */
enum LeaseStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Completed = 'completed';
    case Terminated = 'terminated';
    case Cancelled = 'cancelled';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Active, self::Cancelled],
            self::Active => [self::Completed, self::Terminated],
            default => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isOpen(): bool
    {
        return $this === self::Pending || $this === self::Active;
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Active => 'success',
            self::Completed => 'secondary',
            self::Terminated => 'danger',
            self::Cancelled => 'dark',
        };
    }
}
