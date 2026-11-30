<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Exceptions\PaymentRejectedException;
use App\Domain\Money;
use App\Domain\Payment\BankTransferPayment;
use App\Domain\Payment\CashPayment;
use App\Domain\Payment\EWalletPayment;
use App\Domain\Payment\PaymentMethodFactory;
use PHPUnit\Framework\TestCase;

/** Polymorphism: three implementations of one contract, three different validations. */
class PaymentMethodTest extends TestCase
{
    public function test_cash_accepts_exact_or_greater_tender_and_reports_change(): void
    {
        $result = (new CashPayment())->process(Money::fromDecimal(900), ['tendered' => 1000]);

        $this->assertSame('cash', $result->method);
        $this->assertStringContainsString('100.00', $result->notes);
    }

    public function test_cash_rejects_short_tender(): void
    {
        $this->expectException(PaymentRejectedException::class);
        (new CashPayment())->process(Money::fromDecimal(900), ['tendered' => 500]);
    }

    public function test_bank_transfer_requires_a_reference(): void
    {
        $this->expectException(PaymentRejectedException::class);
        (new BankTransferPayment())->process(Money::fromDecimal(900), []);
    }

    public function test_bank_transfer_accepts_valid_reference(): void
    {
        $result = (new BankTransferPayment())->process(Money::fromDecimal(900), ['reference' => 'bpi-123456']);

        $this->assertSame('BPI-123456', $result->reference);
    }

    public function test_ewallet_requires_numeric_reference(): void
    {
        $this->expectException(PaymentRejectedException::class);
        (new EWalletPayment())->process(Money::fromDecimal(900), ['reference' => 'ABC']);
    }

    public function test_factory_resolves_each_key_to_its_implementation(): void
    {
        $this->assertInstanceOf(CashPayment::class, PaymentMethodFactory::make('cash'));
        $this->assertInstanceOf(BankTransferPayment::class, PaymentMethodFactory::make('bank_transfer'));
        $this->assertInstanceOf(EWalletPayment::class, PaymentMethodFactory::make('ewallet'));
    }

    public function test_factory_rejects_unknown_method(): void
    {
        $this->expectException(PaymentRejectedException::class);
        PaymentMethodFactory::make('crypto');
    }
}
