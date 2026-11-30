<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use App\Domain\Money;

/**
 * INHERITANCE + ABSTRACTION: every line on an invoice is a Charge. The
 * BillingService only knows about this abstract type; each subclass owns the
 * formula that produces its own amount (polymorphic amount()).
 */
abstract class Charge
{
    public function __construct(protected string $description)
    {
    }

    /** Stored in invoice_items.type (rent | utility | late_fee). */
    abstract public function type(): string;

    abstract public function amount(): Money;

    public function description(): string
    {
        return $this->description;
    }

    /** @param iterable<Charge> $charges */
    public static function total(iterable $charges): Money
    {
        $total = Money::zero();
        foreach ($charges as $charge) {
            $total = $total->add($charge->amount());
        }

        return $total;
    }
}
