<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Billing\Charge;
use App\Domain\Billing\LateFeeCharge;
use App\Domain\Billing\RentCharge;
use App\Domain\Billing\UtilityCharge;
use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Money;
use PHPUnit\Framework\TestCase;

/** Inheritance + polymorphism: each Charge subclass computes its own amount(). */
class ChargeTest extends TestCase
{
    public function test_full_month_rent_equals_monthly_rate(): void
    {
        $rent = new RentCharge(Money::fromDecimal(3000), 30, 30, 'Nov 2026');

        $this->assertSame('3000.00', $rent->amount()->toDecimal());
    }

    public function test_partial_month_rent_is_prorated(): void
    {
        $rent = new RentCharge(Money::fromDecimal(3000), 10, 30, 'Nov 2026');

        $this->assertSame('1000.00', $rent->amount()->toDecimal());
        $this->assertStringContainsString('prorated', $rent->description());
    }

    public function test_rent_rejects_days_outside_the_month(): void
    {
        $this->expectException(BusinessRuleException::class);
        new RentCharge(Money::fromDecimal(3000), 31, 30, 'Nov 2026');
    }

    public function test_utility_charge_multiplies_units_by_rate(): void
    {
        $water = new UtilityCharge('water', 5, Money::fromDecimal('35.00'), 'm3');

        $this->assertSame('175.00', $water->amount()->toDecimal());
    }

    public function test_utility_charge_rejects_negative_units(): void
    {
        $this->expectException(BusinessRuleException::class);
        new UtilityCharge('electricity', -1, Money::fromDecimal(12));
    }

    public function test_late_fee_grows_per_day(): void
    {
        $fee = new LateFeeCharge(Money::fromDecimal(1000), 4, 0.005, 0.10);

        $this->assertSame('20.00', $fee->amount()->toDecimal());
    }

    public function test_late_fee_is_capped(): void
    {
        $fee = new LateFeeCharge(Money::fromDecimal(1000), 90, 0.005, 0.10);

        $this->assertSame('100.00', $fee->amount()->toDecimal());
    }

    public function test_total_sums_mixed_charge_types_polymorphically(): void
    {
        $charges = [
            new RentCharge(Money::fromDecimal(3000), 30, 30, 'Nov 2026'),
            new UtilityCharge('water', 5, Money::fromDecimal(35)),
            new LateFeeCharge(Money::fromDecimal(1000), 4, 0.005, 0.10),
        ];

        $this->assertSame('3195.00', Charge::total($charges)->toDecimal());
        $this->assertSame(['rent', 'utility', 'late_fee'], array_map(fn (Charge $c) => $c->type(), $charges));
    }
}
