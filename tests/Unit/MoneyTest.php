<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_adds_without_floating_point_drift(): void
    {
        $sum = Money::fromDecimal('0.10')->add(Money::fromDecimal('0.20'));

        $this->assertSame('0.30', $sum->toDecimal());
    }

    public function test_it_is_immutable(): void
    {
        $a = Money::fromDecimal(100);
        $a->add(Money::fromDecimal(50));

        $this->assertSame('100.00', $a->toDecimal());
    }

    public function test_it_rejects_non_numeric_input(): void
    {
        $this->expectException(BusinessRuleException::class);
        Money::fromDecimal('abc');
    }

    public function test_negative_amounts_format_correctly(): void
    {
        $this->assertSame('-12.50', Money::fromCents(-1250)->toDecimal());
    }
}
