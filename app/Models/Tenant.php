<?php

namespace App\Models;

use App\Enums\LeaseStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $fillable = [
        'first_name', 'last_name', 'student_no', 'occupant_type', 'email', 'phone',
        'guardian_name', 'guardian_phone', 'is_active', 'profile_image_path', 'birthdate', 'address',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'occupant_type' => \App\Enums\OccupantType::class, 'birthdate' => 'date'];
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }

    public function reservationRequests(): HasMany
    {
        return $this->hasMany(ReservationRequest::class);
    }

    public function fullName(): string
    {
        return "{$this->last_name}, {$this->first_name}";
    }

    public function hasOpenLease(): bool
    {
        return $this->leases()->whereIn('status', [LeaseStatus::Pending->value, LeaseStatus::Active->value])->exists();
    }

    public function scopeSearch($query, ?string $term)
    {
        return $term
            ? $query->where(fn ($q) => $q->where('first_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('student_no', 'like', "%{$term}%"))
            : $query;
    }
}
