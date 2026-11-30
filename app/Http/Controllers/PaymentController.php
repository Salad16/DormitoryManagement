<?php

namespace App\Http\Controllers;

use App\Domain\Payment\PaymentMethodFactory;
use App\Http\Controllers\Concerns\HandlesBusinessRules;
use App\Models\Invoice;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    use HandlesBusinessRules;

    public function store(Request $request, Invoice $invoice, PaymentService $payments)
    {
        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(PaymentMethodFactory::all()))],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reference' => ['nullable', 'string', 'max:50'],
            'tendered' => ['nullable', 'numeric', 'min:0'],
        ]);

        return $this->attempt(
            fn () => $payments->record($invoice, $data['method'], $data['amount'], $request->only('reference', 'tendered'), $request->user()),
            route('invoices.show', $invoice),
            'Payment recorded.'
        );
    }
}
