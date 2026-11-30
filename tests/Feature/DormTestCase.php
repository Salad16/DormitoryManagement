<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Lease;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Services\LeaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Shared helpers for the feature tests. */
abstract class DormTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    protected function room(int $capacity = 2, string $rate = '3000.00', array $overrides = []): Room
    {
        static $n = 0;
        $building = Building::firstOrCreate(['name' => 'Test Hall'], ['floors' => 3]);

        return Room::create($overrides + [
            'building_id' => $building->id, 'room_number' => (string) (++$n), 'floor' => 1,
            'type' => 'double', 'capacity' => $capacity, 'monthly_rate' => $rate,
        ]);
    }

    protected function tenant(array $overrides = []): Tenant
    {
        static $n = 0;
        $n++;

        return Tenant::create($overrides + ['first_name' => "T{$n}", 'last_name' => 'Tenant', 'email' => "t{$n}@test.local"]);
    }

    protected function lease(?Room $room = null, ?Tenant $tenant = null, array $data = []): Lease
    {
        return app(LeaseService::class)->initiate($data + [
            'tenant_id' => ($tenant ?? $this->tenant())->id,
            'room_id' => ($room ?? $this->room())->id,
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->addMonths(5)->toDateString(),
        ], $this->admin);
    }

    protected function activeLease(?Room $room = null, ?Tenant $tenant = null): Lease
    {
        return app(LeaseService::class)->activate($this->lease($room, $tenant), $this->admin);
    }
}
