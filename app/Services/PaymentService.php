<?php

namespace App\Services;

use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Money;
use App\Domain\Payment\PaymentMethodFactory;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(private AuditLogger $audit)
    {
    }

    /**
     * Record a payment against an invoice.
     *
     * @param  array<string, mixed>  $details method-specific fields (reference, tendered, ...)
     */
    public function record(Invoice $invoice, string $methodKey, string|float|int $amount, array $details, User $actor): Payment
    {
        return DB::transaction(function () use ($invoice, $methodKey, $amount, $details, $actor) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);
            $money = Money::fromDecimal($amount);

            if (! $money->isPositive()) {
                throw new BusinessRuleException('Payment amount must be greater than zero.');
            }
            if ($money->greaterThan($invoice->balance())) {
                throw new BusinessRuleException('Payment exceeds the remaining balance of ' . $invoice->balance()->format() . '.');
            }

            // POLYMORPHISM: whichever PaymentMethodInterface the key resolves to validates itself.
            $result = PaymentMethodFactory::make($methodKey)->process($money, $details);

            $invoice->applyPayment($money);  // validates invoice state, updates status
            $invoice->save();

            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'method' => $result->method,
                'reference' => $result->reference,
                'amount' => $result->amount->toDecimal(),
                'paid_at' => now(),
                'notes' => $result->notes ?: null,
                'received_by' => $actor->id,
            ]);

            $this->audit->record(
                'payment.recorded',
                "Payment of {$money->format()} ({$result->method}) received for {$invoice->invoice_no}; invoice now {$invoice->status->label()}",
                $payment,
                ['reference' => $result->reference],
                $actor,
            );

            return $payment;
        });
    }
}
