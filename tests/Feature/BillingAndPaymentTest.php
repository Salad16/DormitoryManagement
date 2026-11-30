<?php

namespace Tests\Feature;

use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Exceptions\PaymentRejectedException;
use App\Enums\InvoiceStatus;
use App\Services\BillingService;
use App\Services\PaymentService;

class BillingAndPaymentTest extends DormTestCase
{
    public function test_invoice_total_is_rent_plus_utilities(): void
    {
        $lease = $this->activeLease($this->room(2, '3000.00'));
        $lease->update(['start_date' => now()->subMonths(2)->startOfMonth()]); // full month, no proration

        $invoice = app(BillingService::class)->generate($lease, now(), ['water' => 5, 'electricity' => 100], $this->admin);

        // 3000.00 + 5 x 35.00 + 100 x 12.50 = 4425.00
        $this->assertSame('4425.00', number_format((float) $invoice->total, 2, '.', ''));
        $this->assertCount(3, $invoice->items);
    }

    public function test_rent_is_prorated_for_a_mid_month_start(): void
    {
        $lease = $this->activeLease($this->room(2, '3000.00'));
        $start = now()->startOfMonth()->addDays(9); // occupies from the 10th
        $lease->update(['start_date' => $start]);

        $invoice = app(BillingService::class)->generate($lease, now(), [], $this->admin);

        $days = now()->daysInMonth - 9;
        $expected = round(3000 * $days / now()->daysInMonth, 2);
        $this->assertEquals($expected, (float) $invoice->total);
    }

    public function test_duplicate_invoice_for_the_same_month_is_rejected(): void
    {
        $lease = $this->activeLease();
        app(BillingService::class)->generate($lease, now(), [], $this->admin);

        $this->expectException(BusinessRuleException::class);
        app(BillingService::class)->generate($lease, now(), [], $this->admin);
    }

    public function test_cannot_bill_a_future_month(): void
    {
        $lease = $this->activeLease();

        $this->expectException(BusinessRuleException::class);
        app(BillingService::class)->generate($lease, now()->addMonths(2), [], $this->admin);
    }

    public function test_cannot_bill_a_pending_lease(): void
    {
        $lease = $this->lease();

        $this->expectException(BusinessRuleException::class);
        app(BillingService::class)->generate($lease, now(), [], $this->admin);
    }

    public function test_partial_then_full_payment_moves_invoice_to_paid(): void
    {
        $invoice = app(BillingService::class)->generate($this->activeLease(), now(), [], $this->admin);
        $payments = app(PaymentService::class);

        $payments->record($invoice, 'cash', '1000.00', [], $this->admin);
        $this->assertSame(InvoiceStatus::Partial, $invoice->fresh()->status);

        $payments->record($invoice, 'cash', $invoice->fresh()->balance()->toDecimal(), [], $this->admin);
        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
        $this->assertTrue($invoice->fresh()->balance()->isZero());
    }

    public function test_overpayment_is_rejected_and_nothing_is_saved(): void
    {
        $invoice = app(BillingService::class)->generate($this->activeLease(), now(), [], $this->admin);

        try {
            app(PaymentService::class)->record($invoice, 'cash', '999999.00', [], $this->admin);
            $this->fail('Overpayment should be rejected.');
        } catch (BusinessRuleException) {
        }

        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->fresh()->status);
    }

    public function test_method_specific_validation_is_enforced(): void
    {
        $invoice = app(BillingService::class)->generate($this->activeLease(), now(), [], $this->admin);

        $this->expectException(PaymentRejectedException::class);
        app(PaymentService::class)->record($invoice, 'bank_transfer', '500.00', [], $this->admin); // no reference
    }

    public function test_paid_invoice_cannot_accept_more_payments(): void
    {
        $invoice = app(BillingService::class)->generate($this->activeLease(), now(), [], $this->admin);
        app(PaymentService::class)->record($invoice, 'cash', $invoice->balance()->toDecimal(), [], $this->admin);

        $this->expectException(BusinessRuleException::class);
        app(PaymentService::class)->record($invoice->fresh(), 'cash', '1.00', [], $this->admin);
    }

    public function test_overdue_invoice_adds_a_one_time_late_fee_to_the_next_invoice(): void
    {
        $lease = $this->activeLease($this->room(2, '3000.00'));
        $lease->update(['start_date' => now()->subMonths(3)->startOfMonth()]);
        $billing = app(BillingService::class);

        $old = $billing->generate($lease, now()->subMonth(), [], $this->admin);          // due last month -> overdue
        $next = $billing->generate($lease, now(), [], $this->admin);

        $this->assertDatabaseHas('invoice_items', ['invoice_id' => $next->id, 'type' => 'late_fee']);
        $this->assertTrue($old->fresh()->late_fee_applied);
    }

    public function test_voiding_requires_no_payments(): void
    {
        $invoice = app(BillingService::class)->generate($this->activeLease(), now(), [], $this->admin);
        app(PaymentService::class)->record($invoice, 'cash', '100.00', [], $this->admin);

        $this->expectException(BusinessRuleException::class);
        app(BillingService::class)->void($invoice->fresh(), 'mistake', $this->admin);
    }
}
