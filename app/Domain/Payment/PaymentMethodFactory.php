<?php

declare(strict_types=1);

namespace App\Domain\Payment;

use App\Domain\Exceptions\PaymentRejectedException;

/** Resolves a stored/posted method key into the matching implementation. */
final class PaymentMethodFactory
{
    /** @return array<string, PaymentMethodInterface> keyed by method key */
    public static function all(): array
    {
        $methods = [new CashPayment(), new BankTransferPayment(), new EWalletPayment()];
        $map = [];
        foreach ($methods as $method) {
            $map[$method->key()] = $method;
        }

        return $map;
    }

    public static function make(string $key): PaymentMethodInterface
    {
        return self::all()[$key]
            ?? throw new PaymentRejectedException("Unsupported payment method '{$key}'.");
    }
}
