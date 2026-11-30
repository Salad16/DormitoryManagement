<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Exceptions\BusinessRuleException;

/**
 * Immutable value object for peso amounts.
 *
 * ENCAPSULATION: the amount is stored as integer centavos in a private
 * property, so floating point drift cannot leak into totals, and no caller can
 * mutate an existing amount - every operation returns a new Money.
 */
final class Money
{
    private function __construct(private readonly int $cents)
    {
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public static function fromCents(int $cents): self
    {
        return new self($cents);
    }

    public static function fromDecimal(string|int|float|null $value): self
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            throw new BusinessRuleException('Invalid money amount.');
        }

        return new self((int) round(((float) $value) * 100));
    }

    public function cents(): int
    {
        return $this->cents;
    }

    public function add(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    public function subtract(self $other): self
    {
        return new self($this->cents - $other->cents);
    }

    public function multiply(float $factor): self
    {
        return new self((int) round($this->cents * $factor));
    }

    public function isZero(): bool
    {
        return $this->cents === 0;
    }

    public function isPositive(): bool
    {
        return $this->cents > 0;
    }

    public function isNegative(): bool
    {
        return $this->cents < 0;
    }

    public function greaterThan(self $other): bool
    {
        return $this->cents > $other->cents;
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    /** Decimal string suitable for a DECIMAL(10,2) column, e.g. "1250.50". */
    public function toDecimal(): string
    {
        $sign = $this->cents < 0 ? '-' : '';
        $abs = abs($this->cents);

        return sprintf('%s%d.%02d', $sign, intdiv($abs, 100), $abs % 100);
    }

    public function format(): string
    {
        return '₱' . number_format($this->cents / 100, 2);
    }

    public function __toString(): string
    {
        return $this->toDecimal();
    }
}
