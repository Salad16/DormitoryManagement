<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Room;
use Database\Seeders\DatabaseSeeder;

class SeederTest extends DormTestCase
{
    public function test_seeder_runs_through_the_services_and_respects_invariants(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, Invoice::count());
        foreach (Room::all() as $room) {
            $this->assertLessThanOrEqual($room->capacity, $room->occupants);
        }
    }
}
