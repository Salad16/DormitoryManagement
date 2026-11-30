<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Building;
use App\Models\Lease;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BillingService;
use App\Services\LeaseService;
use App\Services\PaymentService;
use App\Services\ReservationService;
use Illuminate\Database\Seeder;

/**
 * Sample data. It drives the real services, so the seeded leases, invoices and
 * payments obey exactly the same business rules as the live application.
 *
 * Logins:  admin@dorm.test / password   (administrator)
 *          staff@dorm.test / password   (dorm staff)
 *          maria.santos@student.test / password   (tenant portal, has a room)
 *          nico.aquino@student.test / password    (tenant portal, pending reservation request)
 */
class DatabaseSeeder extends Seeder
{
    public function run(LeaseService $leases, BillingService $billing, PaymentService $payments, ReservationService $reservations): void
    {
        $admin = User::create(['name' => 'Dorm Admin', 'email' => 'admin@dorm.test', 'password' => 'password', 'role' => UserRole::Admin, 'phone' => '09170000001']);
        User::create(['name' => 'Staff Member', 'email' => 'staff@dorm.test', 'password' => 'password', 'role' => UserRole::Staff, 'phone' => '09170000002']);
        User::create(['name' => 'Former Staff', 'email' => 'former@dorm.test', 'password' => 'password', 'role' => UserRole::Staff, 'is_active' => false]);

        // --- Master data -----------------------------------------------------
        $north = Building::create([
            'name' => 'North Hall',
            'address' => '12 University Ave',
            'floors' => 3,
            'description' => 'Four-storey contemporary residence with light exterior walls, warm wood accents, balconies, and a rooftop terrace.',
            'image_path' => 'buildings/north-hall.jpg',
        ]);
        $south = Building::create([
            'name' => 'South Hall',
            'address' => '14 University Ave',
            'floors' => 2,
            'description' => 'Two-storey residence with a covered front porch, a gray exterior, and landscaped surroundings.',
            'image_path' => 'buildings/south-hall.jpg',
        ]);

        $rooms = [];
        $amenitiesByType = [
            'single' => '1 bed, sink, shared bathroom, and wardrobe.',
            'double' => '2 beds, sink, shared bathroom, and wardrobe.',
            'quad' => '4 beds, 2 sinks, shared bathroom, and study desks.',
            'bunk' => '6 beds, sink, shared bathroom, and lockers.',
        ];
        foreach ([[$north, 101, 'double', 2, '3500.00'], [$north, 102, 'double', 2, '3500.00'], [$north, 201, 'quad', 4, '2200.00'],
                  [$north, 202, 'single', 1, '5500.00'], [$south, 101, 'quad', 4, '2000.00'], [$south, 102, 'bunk', 6, '1500.00'],
                  [$south, 201, 'double', 2, '3200.00'], [$south, 202, 'single', 1, '5000.00']] as [$b, $no, $type, $cap, $rate]) {
            $rooms[] = Room::create(['building_id' => $b->id, 'room_number' => (string) $no, 'floor' => intdiv($no, 100), 'type' => $type, 'capacity' => $cap, 'monthly_rate' => $rate, 'amenities' => $amenitiesByType[$type]]);
        }
        $rooms[7]->update(['status' => Room::STATUS_MAINTENANCE, 'notes' => 'Water leak repair']);

        $names = [['Maria', 'Santos'], ['Juan', 'Dela Cruz'], ['Ana', 'Reyes'], ['Pedro', 'Garcia'], ['Liza', 'Mendoza'], ['Carlo', 'Ramos'], ['Bea', 'Torres'], ['Nico', 'Aquino']];
        $tenants = [];
        foreach ($names as $i => [$first, $last]) {
            $tenants[] = Tenant::create([
                'first_name' => $first, 'last_name' => $last, 'student_no' => sprintf('2026-%04d', $i + 1),
                'email' => strtolower($first) . '.' . strtolower(str_replace(' ', '', $last)) . '@student.test',
                'phone' => '0918000' . sprintf('%04d', $i + 1), 'guardian_name' => "Guardian of {$first}", 'guardian_phone' => '0919000' . sprintf('%04d', $i + 1),
            ]);
        }

        // Demo tenant login linked to the first tenant record (so the portal shows a room and bills).
        User::create(['name' => 'Maria Santos', 'email' => $tenants[0]->email, 'password' => 'password', 'role' => UserRole::Tenant, 'tenant_id' => $tenants[0]->id, 'phone' => $tenants[0]->phone]);

        // --- Leases (through the service) -----------------------------------
        $start = now()->subMonths(2)->startOfMonth()->addDays(4);
        $end = now()->addMonths(3)->endOfMonth()->startOfDay();
        $plan = [[0, 0], [1, 0], [2, 2], [3, 2], [4, 3], [5, 4]]; // tenant index => room index
        $active = [];
        foreach ($plan as [$t, $r]) {
            $lease = $leases->initiate(['tenant_id' => $tenants[$t]->id, 'room_id' => $rooms[$r]->id, 'start_date' => $start, 'end_date' => $end, 'deposit' => 3000], $admin);
            $active[] = $leases->activate($lease, $admin);
        }
        // One reservation that has not moved in yet.
        $leases->initiate(['tenant_id' => $tenants[6]->id, 'room_id' => $rooms[5]->id, 'start_date' => now()->addDays(10), 'end_date' => now()->addMonths(6)], $admin);

        // A remote tenant who asked for a room online; waiting in Staff > Reservation requests.
        $remote = User::create(['name' => 'Nico Aquino', 'email' => $tenants[7]->email, 'password' => 'password', 'role' => UserRole::Tenant, 'tenant_id' => $tenants[7]->id, 'phone' => $tenants[7]->phone]);
        $reservations->submit($tenants[7], [
            'room_id' => $rooms[1]->id, 'occupant_type' => 'student', 'id_number' => $tenants[7]->student_no, 'affiliation' => 'BS Computer Science',
            'start_date' => now()->addDays(7)->toDateString(), 'end_date' => now()->addMonths(5)->toDateString(), 'message' => 'I live far away and cannot visit the office.',
        ], $remote);

        // --- Billing + payments ---------------------------------------------
        foreach ($active as $n => $lease) {
            for ($m = 2; $m >= 0; $m--) {
                $period = now()->subMonths($m)->startOfMonth();
                $invoice = $billing->generate($lease, $period, ['water' => 4 + $n, 'electricity' => 60 + $n * 10], $admin);

                $isCurrent = $m === 0;
                if ($n === 4 && $m > 0) {
                    continue;   // tenant #5 never pays -> overdue + late fee appears on the next invoice
                }
                if ($isCurrent && $n % 2 === 1) {
                    continue;   // current month still open for some tenants
                }
                $method = ['cash', 'bank_transfer', 'ewallet'][$n % 3];
                $amount = $isCurrent && $n === 2 ? (float) $invoice->balance()->toDecimal() / 2 : $invoice->balance()->toDecimal();
                $payments->record($invoice, $method, $amount, ['reference' => $method === 'ewallet' ? (string) random_int(1000000000, 9999999999) : 'BNK' . random_int(100000, 999999), 'tendered' => $amount], $admin);
            }
        }
    }
}
