<?php

declare(strict_types=1);

namespace App\Domain\Payment;

use App\Domain\Money;

final class PaymentResult
{
    public function __construct(
        public readonly string $method,
        public readonly string $reference,
        public readonly Money $amount,
        public readonly string $notes = '',
    ) {
    }
}
