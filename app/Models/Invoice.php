<?php

namespace App\Models;

use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Money;
use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    // ENCAPSULATION: amount_paid and status are not fillable; applyPayment() and
    // markVoid() are the only ways to change them, and they enforce the rules.
    protected $fillable = ['invoice_no', 'lease_id', 'period', 'due_date', 'total', 'created_by'];

    protected $attributes = ['status' => 'unpaid', 'amount_paid' => 0];

    protected function casts(): array
    {
        return [
            'period' => 'date',
            'due_date' => 'date',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'status' => InvoiceStatus::class,
            'late_fee_applied' => 'boolean',
        ];
    }

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function totalMoney(): Money
    {
        return Money::fromDecimal($this->total);
    }

    public function paidMoney(): Money
    {
        return Money::fromDecimal($this->amount_paid);
    }

    public function balance(): Money
    {
        if ($this->status === InvoiceStatus::Void) {
            return Money::zero();
        }

        return $this->totalMoney()->subtract($this->paidMoney());
    }

    public function isOverdue(): bool
    {
        return $this->status->isOpen() && $this->due_date->lt(today());
    }

    /** Record money received; moves the invoice unpaid -> partial -> paid. */
    public function applyPayment(Money $amount): void
    {
        if (! $this->status->isOpen()) {
            throw new BusinessRuleException("Invoice {$this->invoice_no} is {$this->status->label()} and cannot accept payments.");
        }
        if (! $amount->isPositive()) {
            throw new BusinessRuleException('Payment amount must be greater than zero.');
        }
        if ($amount->greaterThan($this->balance())) {
            throw new BusinessRuleException('Payment exceeds the remaining balance of ' . $this->balance()->format() . '.');
        }

        $this->amount_paid = $this->paidMoney()->add($amount)->toDecimal();
        $this->status = $this->balance()->isZero() ? InvoiceStatus::Paid : InvoiceStatus::Partial;
    }

    public function markVoid(string $reason): void
    {
        if (! $this->status->isOpen()) {
            throw new BusinessRuleException('Only open invoices can be voided.');
        }
        if ($this->paidMoney()->isPositive()) {
            throw new BusinessRuleException('An invoice with recorded payments cannot be voided.');
        }
        $this->status = InvoiceStatus::Void;
        $this->void_reason = $reason;
    }

    public function scopeSearch($query, ?string $term)
    {
        return $term
            ? $query->where(fn ($q) => $q->where('invoice_no', 'like', "%{$term}%")
                ->orWhereHas('lease.tenant', fn ($t) => $t->search($term)))
            : $query;
    }
}
