<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password', 'role', 'is_active', 'tenant_id', 'birthdate', 'employee_id', 'address'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'birthdate' => 'date',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isTenant(): bool
    {
        return $this->role === UserRole::Tenant;
    }

    /** Admin or dorm staff (anyone allowed into the management area). */
    public function isStaffOrAdmin(): bool
    {
        return $this->role === UserRole::Admin || $this->role === UserRole::Staff;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }
}
