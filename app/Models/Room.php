<?php

namespace App\Models;

use App\Domain\Money;
use App\Domain\Occupancy\RoomCapacity;
use App\Enums\LeaseStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_MAINTENANCE = 'maintenance';

    // ENCAPSULATION: `occupants` is intentionally NOT fillable. It can only change
    // through occupy()/vacate(), which go through the RoomCapacity invariant.
    protected $fillable = ['building_id', 'room_number', 'floor', 'type', 'capacity', 'monthly_rate', 'status', 'notes', 'amenities', 'image_path'];

    protected $attributes = ['occupants' => 0, 'status' => self::STATUS_AVAILABLE];

    protected function casts(): array
    {
        return ['monthly_rate' => 'decimal:2', 'capacity' => 'integer', 'occupants' => 'integer'];
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }

    public function reservationRequests(): HasMany
    {
        return $this->hasMany(ReservationRequest::class);
    }

    /** Beds not yet promised to a pending or active lease. */
    public function freeBeds(): int
    {
        return max(0, (int) $this->capacity - $this->reservedBeds());
    }

    public function label(): string
    {
        return ($this->building?->name ?? 'Building') . ' - ' . $this->room_number;
    }

    public function rate(): Money
    {
        return Money::fromDecimal($this->monthly_rate);
    }

    public function capacityState(): RoomCapacity
    {
        return new RoomCapacity((int) $this->capacity, (int) $this->occupants);
    }

    /** Move one occupant in (does not save by itself). */
    public function occupy(): void
    {
        $state = $this->capacityState();
        $state->occupy();
        $this->occupants = $state->occupants();
    }

    /** Move one occupant out (does not save by itself). */
    public function vacate(): void
    {
        $state = $this->capacityState();
        $state->vacate();
        $this->occupants = $state->occupants();
    }

    /** Change number of beds; refuses to go below current occupants. */
    public function resize(int $newCapacity): void
    {
        $state = new RoomCapacity($newCapacity, (int) $this->occupants); // throws if invalid
        $this->capacity = $state->capacity();
    }

    public function isUnderMaintenance(): bool
    {
        return $this->status === self::STATUS_MAINTENANCE;
    }

    /** Beds already promised to pending or active leases. */
    public function reservedBeds(): int
    {
        return $this->leases()->whereIn('status', [LeaseStatus::Pending->value, LeaseStatus::Active->value])->count();
    }

    public function scopeSearch($query, ?string $term)
    {
        return $term ? $query->where('room_number', 'like', "%{$term}%") : $query;
    }
}
