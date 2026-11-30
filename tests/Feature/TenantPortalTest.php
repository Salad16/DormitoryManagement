<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BillingService;

/** Tenant self-registration and the limited tenant role. */
class TenantPortalTest extends DormTestCase
{
    private function registrationData(array $overrides = []): array
    {
        return $overrides + [
            'first_name' => 'Rina', 'last_name' => 'Cruz', 'email' => 'rina@test.local',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ];
    }

    private function tenantUser(Tenant $tenant): User
    {
        return User::factory()->create(['role' => UserRole::Tenant, 'tenant_id' => $tenant->id, 'email' => $tenant->email]);
    }

    public function test_a_visitor_can_register_and_lands_in_the_portal(): void
    {
        $this->post('/register', $this->registrationData())->assertRedirect('/portal');

        $user = User::where('email', 'rina@test.local')->first();
        $this->assertSame(UserRole::Tenant, $user->role);
        $this->assertNotNull($user->tenant_id);
        $this->assertDatabaseHas('tenants', ['email' => 'rina@test.local']);
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.registered']);
    }

    public function test_registration_cannot_be_used_to_choose_a_privileged_role(): void
    {
        $this->post('/register', $this->registrationData(['role' => 'admin', 'is_active' => 1]));

        $this->assertSame(UserRole::Tenant, User::where('email', 'rina@test.local')->first()->role);
    }

    public function test_registration_links_to_an_existing_tenant_record(): void
    {
        $tenant = $this->tenant(['email' => 'rina@test.local', 'student_no' => '2026-9999']);

        $this->post('/register', $this->registrationData(['student_no' => '2026-9999']))->assertRedirect('/portal');

        $this->assertSame($tenant->id, User::where('email', 'rina@test.local')->first()->tenant_id);
        $this->assertSame(1, Tenant::where('email', 'rina@test.local')->count());
    }

    public function test_wrong_student_number_cannot_claim_an_existing_tenant(): void
    {
        $this->tenant(['email' => 'rina@test.local', 'student_no' => '2026-9999']);

        $this->post('/register', $this->registrationData(['student_no' => '2026-0000']))->assertSessionHas('error');

        $this->assertDatabaseMissing('users', ['email' => 'rina@test.local']);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'rina@test.local']);

        $this->post('/register', $this->registrationData())->assertSessionHas('error');
    }

    public function test_tenant_is_kept_out_of_the_management_area(): void
    {
        $user = $this->tenantUser($this->tenant());

        foreach (['/tenants', '/leases', '/invoices', '/reports', '/rooms', '/users', '/audit'] as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/portal');
        $this->actingAs($user)->get('/portal')->assertOk();
    }

    public function test_staff_cannot_open_the_tenant_portal(): void
    {
        $this->actingAs(User::factory()->create())->get('/portal')->assertForbidden();
    }

    public function test_tenant_sees_only_their_own_invoices(): void
    {
        $mine = $this->tenant();
        $other = $this->tenant();
        $myInvoice = app(BillingService::class)->generate($this->activeLease(null, $mine), now(), [], $this->admin);
        $otherInvoice = app(BillingService::class)->generate($this->activeLease(null, $other), now(), [], $this->admin);

        $user = $this->tenantUser($mine);
        $this->actingAs($user)->get("/portal/invoices/{$myInvoice->id}")->assertOk();
        $this->actingAs($user)->get("/portal/invoices/{$otherInvoice->id}")->assertNotFound();
    }

    public function test_deactivated_tenant_cannot_log_in(): void
    {
        $user = $this->tenantUser($this->tenant());
        $user->update(['is_active' => false, 'password' => 'secret123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])->assertSessionHasErrors('email');
    }
}
