<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Money;

/** Metered utility (water, electricity): consumption x rate per unit. */
class UtilityCharge extends Charge
{
    public function __construct(
        private string $utility,
        private float $units,
        private Money $ratePerUnit,
        string $unitLabel = 'unit',
    ) {
        if ($units < 0) {
            throw new BusinessRuleException('Utility consumption cannot be negative.');
        }
        parent::__construct(sprintf('%s: %s %s @ %s', ucfirst($utility), rtrim(rtrim(number_format($units, 2, '.', ''), '0'), '.'), $unitLabel, $ratePerUnit->format()));
    }

    public function type(): string
    {
        return 'utility';
    }

    public function amount(): Money
    {
        return $this->ratePerUnit->multiply($this->units);
    }
}
