<?php

namespace App\Models;

use App\Domain\Exceptions\InvalidStateTransitionException;
use App\Enums\OccupantType;
use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationRequest extends Model
{
    // status / decision fields change only through transitionTo() inside ReservationService.
    protected $fillable = ['tenant_id', 'room_id', 'occupant_type', 'id_number', 'affiliation', 'start_date', 'end_date', 'message'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => ReservationStatus::class,
            'occupant_type' => OccupantType::class,
            'decided_at' => 'datetime',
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

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function transitionTo(ReservationStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw new InvalidStateTransitionException(
                "A {$this->status->label()} request cannot become {$next->label()}."
            );
        }
        $this->status = $next;
    }

    public function scopePending($query)
    {
        return $query->where('status', ReservationStatus::Pending->value);
    }
}
