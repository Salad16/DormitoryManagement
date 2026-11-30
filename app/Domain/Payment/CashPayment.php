<?php

declare(strict_types=1);

namespace App\Domain\Payment;

use App\Domain\Exceptions\PaymentRejectedException;
use App\Domain\Money;

class CashPayment implements PaymentMethodInterface
{
    public function key(): string
    {
        return 'cash';
    }

    public function label(): string
    {
        return 'Cash';
    }

    public function process(Money $amount, array $details): PaymentResult
    {
        $notes = '';
        if (isset($details['tendered']) && $details['tendered'] !== '') {
            $tendered = Money::fromDecimal($details['tendered']);
            if ($amount->greaterThan($tendered)) {
                throw new PaymentRejectedException('Cash tendered is less than the amount being paid.');
            }
            $notes = 'Change: ' . $tendered->subtract($amount)->format();
        }

        return new PaymentResult($this->key(), 'CASH-' . strtoupper(bin2hex(random_bytes(4))), $amount, $notes);
    }
}
