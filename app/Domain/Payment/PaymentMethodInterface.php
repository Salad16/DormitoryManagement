<?php

declare(strict_types=1);

namespace App\Domain\Payment;

use App\Domain\Money;

/**
 * ABSTRACTION / POLYMORPHISM contract. PaymentService depends only on this
 * interface; each way of paying validates its own proof of payment.
 */
interface PaymentMethodInterface
{
    /** Machine key stored in payments.method. */
    public function key(): string;

    public function label(): string;

    /**
     * Validate the method-specific details and confirm the payment.
     *
     * @param  array<string, mixed>  $details
     * @throws \App\Domain\Exceptions\PaymentRejectedException
     */
    public function process(Money $amount, array $details): PaymentResult;
}
