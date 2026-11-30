<?php

namespace App\Models;

use App\Domain\Exceptions\InvalidStateTransitionException;
use App\Domain\Money;
use App\Enums\InvoiceStatus;
use App\Enums\LeaseStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lease extends Model
{
    // status / moved_in_at / ended_at / termination_reason are not fillable:
    // they change only through transitionTo() inside LeaseService.
    protected $fillable = ['tenant_id', 'room_id', 'start_date', 'end_date', 'monthly_rate', 'deposit', 'notes', 'created_by'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'monthly_rate' => 'decimal:2',
            'deposit' => 'decimal:2',
            'status' => LeaseStatus::class,
            'moved_in_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function rate(): Money
    {
        return Money::fromDecimal($this->monthly_rate);
    }

    /** Guarded state change: only transitions allowed by the LeaseStatus state machine. */
    public function transitionTo(LeaseStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw new InvalidStateTransitionException(
                "A {$this->status->label()} lease cannot become {$next->label()}."
            );
        }
        $this->status = $next;
    }

    public function outstandingBalance(): Money
    {
        $total = Money::zero();
        foreach ($this->invoices()->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])->get() as $invoice) {
            $total = $total->add($invoice->balance());
        }

        return $total;
    }
}
