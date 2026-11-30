<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Money;

/**
 * Penalty on an overdue balance: daily rate x days late, never more than the cap
 * (both are fractions of the overdue balance, e.g. 0.005 = 0.5% per day, 0.10 = 10%).
 */
class LateFeeCharge extends Charge
{
    public function __construct(
        private Money $overdueBalance,
        private int $daysLate,
        private float $dailyRate,
        private float $capRate,
        string $invoiceNo = '',
    ) {
        if ($daysLate < 1) {
            throw new BusinessRuleException('A late fee requires at least one day overdue.');
        }
        if ($overdueBalance->isNegative()) {
            throw new BusinessRuleException('Overdue balance cannot be negative.');
        }
        parent::__construct(trim("Late fee on {$invoiceNo} ({$daysLate} days overdue)"));
    }

    public function type(): string
    {
        return 'late_fee';
    }

    public function amount(): Money
    {
        $fraction = min($this->dailyRate * $this->daysLate, $this->capRate);

        return $this->overdueBalance->multiply($fraction);
    }
}
