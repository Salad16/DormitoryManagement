<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Money;

/** Monthly rent, prorated when the tenant occupies only part of the month. */
class RentCharge extends Charge
{
    public function __construct(
        private Money $monthlyRate,
        private int $occupiedDays,
        private int $daysInMonth,
        string $periodLabel,
        private int $sharingTenantCount = 1,
    ) {
        if ($daysInMonth < 28 || $daysInMonth > 31) {
            throw new BusinessRuleException('Days in month must be between 28 and 31.');
        }
        if ($occupiedDays < 1 || $occupiedDays > $daysInMonth) {
            throw new BusinessRuleException('Occupied days must be within the billing month.');
        }
        if ($sharingTenantCount < 1) {
            throw new BusinessRuleException('Rent must be shared by at least one tenant.');
        }

        $suffix = $sharingTenantCount > 1 ? " (shared by {$sharingTenantCount} tenants)" : '';
        if ($occupiedDays !== $daysInMonth) {
            $suffix .= " (prorated {$occupiedDays}/{$daysInMonth} days)";
        }
        parent::__construct("Room rent for {$periodLabel}{$suffix}");
    }

    public function type(): string
    {
        return 'rent';
    }

    public function amount(): Money
    {
        if ($this->occupiedDays === $this->daysInMonth) {
            return $this->monthlyRate;
        }

        return $this->monthlyRate->multiply($this->occupiedDays / $this->daysInMonth);
    }
}
