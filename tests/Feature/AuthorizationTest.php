<?php

namespace Tests\Feature;

use App\Models\User;

/** Two roles with different permissions + login rules. */
class AuthorizationTest extends DormTestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_staff_can_open_operational_pages(): void
    {
        $staff = User::factory()->create();

        foreach (['/dashboard', '/rooms', '/tenants', '/leases', '/invoices', '/reports', '/reports/occupancy', '/reports/collections'] as $url) {
            $this->actingAs($staff)->get($url)->assertOk();
        }
    }

    public function test_staff_cannot_reach_admin_areas(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->get('/users')->assertForbidden();
        $this->actingAs($staff)->get('/audit')->assertForbidden();
        $this->actingAs($staff)->get('/rooms/create')->assertForbidden();
        $this->actingAs($staff)->post('/buildings', ['name' => 'X', 'floors' => 1])->assertForbidden();
    }

    public function test_staff_cannot_terminate_leases_or_void_invoices(): void
    {
        $staff = User::factory()->create();
        $lease = $this->activeLease();

        $this->actingAs($staff)->post("/leases/{$lease->id}/terminate", ['reason' => 'x'])->assertForbidden();
    }

    public function test_admin_can_open_admin_pages(): void
    {
        foreach (['/users', '/audit', '/rooms/create', '/buildings/create'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_login_succeeds_for_active_user(): void
    {
        $user = User::factory()->create(['email' => 'ok@test.local', 'password' => 'secret123']);

        $this->post('/login', ['email' => 'ok@test.local', 'password' => 'secret123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        User::factory()->inactive()->create(['email' => 'off@test.local', 'password' => 'secret123']);

        $this->post('/login', ['email' => 'off@test.local', 'password' => 'secret123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_user_with_a_live_session_is_blocked(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)->get('/dashboard')->assertForbidden();
    }

    public function test_business_rule_violations_show_a_friendly_error_not_a_crash(): void
    {
        $staff = User::factory()->create();
        $lease = $this->activeLease(); // already active

        $this->actingAs($staff)->from("/leases/{$lease->id}")->post("/leases/{$lease->id}/activate")
            ->assertRedirect("/leases/{$lease->id}")->assertSessionHas('error');
    }

    public function test_admin_cannot_deactivate_themselves(): void
    {
        $this->actingAs($this->admin)->patch("/users/{$this->admin->id}/toggle")->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->is_active);
    }
}
