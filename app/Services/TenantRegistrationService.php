<?php

namespace App\Services;

use App\Domain\Exceptions\BusinessRuleException;
use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Self-registration for tenants.
 *
 * - If the dorm office already registered this person (same e-mail), the new login is linked
 *   to that tenant record. When the record has a student number it must be supplied and match.
 * - Otherwise a new tenant record is created.
 * The account always gets the limited "tenant" role - never staff or admin.
 */
class TenantRegistrationService
{
    public function __construct(private AuditLogger $audit)
    {
    }

    /** @param array{first_name:string,last_name:string,email:string,phone?:?string,student_no?:?string,password:string} $data */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $email = strtolower(trim($data['email']));
            $studentNo = trim((string) ($data['student_no'] ?? '')) ?: null;

            if (User::where('email', $email)->exists()) {
                throw new BusinessRuleException('An account with this email already exists. Try logging in instead.');
            }

            $tenant = Tenant::where('email', $email)->first();

            if ($tenant) {
                if (User::where('tenant_id', $tenant->id)->exists()) {
                    throw new BusinessRuleException('This tenant already has an account.');
                }
                if (! $tenant->is_active) {
                    throw new BusinessRuleException('This tenant record is inactive. Please see the dorm office.');
                }
                if ($tenant->student_no && strcasecmp($tenant->student_no, (string) $studentNo) !== 0) {
                    throw new BusinessRuleException('The student number does not match our records for that email. Please check it or see the dorm office.');
                }
            } else {
                if ($studentNo && Tenant::where('student_no', $studentNo)->exists()) {
                    throw new BusinessRuleException('That student number is already registered. Please see the dorm office.');
                }
                $tenant = Tenant::create([
                    'first_name' => trim($data['first_name']),
                    'last_name' => trim($data['last_name']),
                    'student_no' => $studentNo,
                    'email' => $email,
                    'phone' => $data['phone'] ?? null,
                ]);
            }

            $user = User::create([
                'name' => $tenant->first_name . ' ' . $tenant->last_name,
                'email' => $email,
                'phone' => $data['phone'] ?? $tenant->phone,
                'password' => $data['password'],
                'role' => UserRole::Tenant,      // fixed here: never taken from the request
                'tenant_id' => $tenant->id,
                'is_active' => true,
            ]);

            $this->audit->record('user.registered', "Tenant {$user->email} registered an account", $user, [], $user);

            return $user;
        });
    }
}
