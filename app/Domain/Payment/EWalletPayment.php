<?php

declare(strict_types=1);

namespace App\Domain\Payment;

use App\Domain\Exceptions\PaymentRejectedException;
use App\Domain\Money;

/** E-wallet (e.g. GCash/Maya): needs a numeric transaction reference. */
class EWalletPayment implements PaymentMethodInterface
{
    public function key(): string
    {
        return 'ewallet';
    }

    public function label(): string
    {
        return 'E-wallet';
    }

    public function process(Money $amount, array $details): PaymentResult
    {
        $reference = preg_replace('/\s+/', '', (string) ($details['reference'] ?? ''));
        if (! preg_match('/^\d{10,13}$/', $reference)) {
            throw new PaymentRejectedException('E-wallet payments need a 10-13 digit transaction reference.');
        }
        if ($amount->greaterThan(Money::fromDecimal(50000))) {
            throw new PaymentRejectedException('E-wallet payments are limited to ₱50,000.00 per transaction.');
        }

        return new PaymentResult($this->key(), $reference, $amount, 'E-wallet transfer confirmed by reference.');
    }
}
