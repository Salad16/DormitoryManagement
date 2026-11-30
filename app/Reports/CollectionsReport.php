<?php

namespace App\Reports;

use App\Domain\Money;
use App\Models\Invoice;
use App\Models\Payment;
use Carbon\Carbon;

/** Payments received in the period, with totals per payment method. */
class CollectionsReport implements ReportGeneratorInterface
{
    public function key(): string
    {
        return 'collections';
    }

    public function title(): string
    {
        return 'Billing & Collections Report';
    }

    public function columns(): array
    {
        return ['Paid on', 'Invoice', 'Tenant', 'Method', 'Reference', 'Amount'];
    }

    private function query(Carbon $from, Carbon $to)
    {
        return Payment::with(['invoice.lease.tenant'])
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('paid_at');
    }

    public function rows(Carbon $from, Carbon $to): array
    {
        return $this->query($from, $to)->get()->map(fn (Payment $p) => [
            $p->paid_at->format('M d, Y H:i'),
            $p->invoice->invoice_no,
            $p->invoice->lease->tenant->fullName(),
            $p->methodLabel(),
            $p->reference,
            Money::fromDecimal($p->amount)->format(),
        ])->all();
    }

    public function summary(Carbon $from, Carbon $to): array
    {
        $payments = $this->query($from, $to)->get();
        $summary = ['Total collected' => Money::fromCents((int) round($payments->sum(fn ($p) => (float) $p->amount * 100)))->format()];

        foreach ($payments->groupBy('method') as $method => $group) {
            $summary['  ' . $group->first()->methodLabel()] = Money::fromCents((int) round($group->sum(fn ($p) => (float) $p->amount * 100)))->format();
        }

        $open = Invoice::whereIn('status', ['unpaid', 'partial'])->get();
        $receivable = Money::zero();
        foreach ($open as $invoice) {
            $receivable = $receivable->add($invoice->balance());
        }
        $summary['Outstanding receivables (all open invoices)'] = $receivable->format();

        return $summary;
    }
}
