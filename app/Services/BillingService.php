<?php

namespace App\Services;

use App\Domain\Billing\Charge;
use App\Domain\Billing\LateFeeCharge;
use App\Domain\Billing\RentCharge;
use App\Domain\Billing\UtilityCharge;
use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Money;
use App\Enums\InvoiceStatus;
use App\Enums\LeaseStatus;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BillingService
{
    public function __construct(private AuditLogger $audit)
    {
    }

    /**
     * Generate the monthly invoice for a lease.
     *
     * @param  array<string, float|int|string|null>  $utilityUnits e.g. ['water' => 5, 'electricity' => 80]
     */
    public function generate(Lease $lease, Carbon $period, array $utilityUnits, User $actor): Invoice
    {
        $period = $period->copy()->startOfMonth();

        return DB::transaction(function () use ($lease, $period, $utilityUnits, $actor) {
            $lease = Lease::lockForUpdate()->with('tenant', 'room')->findOrFail($lease->id);

            if ($lease->status !== LeaseStatus::Active) {
                throw new BusinessRuleException('Invoices can only be generated for active leases.');
            }
            if ($period->lt($lease->start_date->copy()->startOfMonth()) || $period->gt($lease->end_date)) {
                throw new BusinessRuleException('The billing month is outside the lease term.');
            }
            if ($lease->invoices()->whereDate('period', $period)->exists()) {
                throw new BusinessRuleException('An invoice for ' . $period->format('F Y') . ' already exists for this lease.');
            }

            $charges = [$this->rentCharge($lease, $period)];

            foreach (config('dorm.utilities') as $key => $cfg) {
                $units = (float) ($utilityUnits[$key] ?? 0);
                if ($units > 0) {
                    $charges[] = new UtilityCharge($key, $units, Money::fromDecimal($cfg['rate']), $cfg['unit']);
                }
            }

            // Late fees on earlier overdue invoices (charged once per invoice).
            $feedInvoices = [];
            $overdue = $lease->invoices()->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])
                ->where('late_fee_applied', false)->whereDate('due_date', '<', today())->get();
            foreach ($overdue as $old) {
                $daysLate = (int) $old->due_date->diffInDays(today(), true);
                if ($daysLate >= 1 && $old->balance()->isPositive()) {
                    $charges[] = new LateFeeCharge($old->balance(), $daysLate, config('dorm.late_fee.daily_rate'), config('dorm.late_fee.cap_rate'), $old->invoice_no);
                    $feedInvoices[] = $old;
                }
            }

            $invoice = Invoice::create([
                'invoice_no' => sprintf('INV-%s-%04d', $period->format('Ym'), $lease->id),
                'lease_id' => $lease->id,
                'period' => $period,
                'due_date' => $period->copy()->day(config('dorm.due_day')),
                'total' => Charge::total($charges)->toDecimal(),
                'created_by' => $actor->id,
            ]);

            foreach ($charges as $charge) {
                $invoice->items()->create([
                    'type' => $charge->type(),
                    'description' => $charge->description(),
                    'amount' => $charge->amount()->toDecimal(),
                ]);
            }
            foreach ($feedInvoices as $old) {
                $old->late_fee_applied = true;
                $old->save();
            }

            $this->audit->record('invoice.generated', "Invoice {$invoice->invoice_no} generated ({$invoice->totalMoney()->format()})", $invoice, [], $actor);

            return $invoice;
        });
    }

    public function void(Invoice $invoice, string $reason, User $actor): Invoice
    {
        if (trim($reason) === '') {
            throw new BusinessRuleException('A reason is required to void an invoice.');
        }

        return DB::transaction(function () use ($invoice, $reason, $actor) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);
            $invoice->markVoid($reason);
            $invoice->save();
            $this->audit->record('invoice.voided', "Invoice {$invoice->invoice_no} voided: {$reason}", $invoice, [], $actor);

            return $invoice;
        });
    }

    private function rentCharge(Lease $lease, Carbon $period): RentCharge
    {
        $monthEnd = $period->copy()->endOfMonth()->startOfDay();
        $from = $lease->start_date->gt($period) ? $lease->start_date->copy() : $period->copy();
        $to = $lease->end_date->lt($monthEnd) ? $lease->end_date->copy() : $monthEnd;
        $sharingTenantCount = Lease::query()
            ->where('room_id', $lease->room_id)
            ->where('status', LeaseStatus::Active->value)
            ->whereDate('start_date', '<=', $monthEnd)
            ->whereDate('end_date', '>=', $period)
            ->count();

        return new RentCharge(
            $lease->rate()->multiply(1 / max(1, $sharingTenantCount)),
            (int) $from->diffInDays($to, true) + 1,
            $period->daysInMonth,
            $period->format('F Y'),
            $sharingTenantCount,
        );
    }
}
