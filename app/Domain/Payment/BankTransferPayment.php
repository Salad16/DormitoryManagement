<?php

declare(strict_types=1);

namespace App\Domain\Payment;

use App\Domain\Exceptions\PaymentRejectedException;
use App\Domain\Money;

class BankTransferPayment implements PaymentMethodInterface
{
    public function key(): string
    {
        return 'bank_transfer';
    }

    public function label(): string
    {
        return 'Bank transfer';
    }

    public function process(Money $amount, array $details): PaymentResult
    {
        $reference = trim((string) ($details['reference'] ?? ''));
        if (! preg_match('/^[A-Za-z0-9\-]{6,30}$/', $reference)) {
            throw new PaymentRejectedException('Bank transfer needs a 6-30 character alphanumeric reference number.');
        }

        return new PaymentResult($this->key(), strtoupper($reference), $amount, 'Bank transfer confirmed by reference.');
    }
}
