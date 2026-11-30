<?php

namespace App\Reports;

use App\Enums\LeaseStatus;
use App\Models\Lease;
use App\Models\Room;
use Carbon\Carbon;

/** Leases that overlap the chosen period, plus current bed occupancy. */
class OccupancyReport implements ReportGeneratorInterface
{
    public function key(): string
    {
        return 'occupancy';
    }

    public function title(): string
    {
        return 'Occupancy & Lease Report';
    }

    public function columns(): array
    {
        return ['Building / Room', 'Tenant', 'Start', 'End', 'Monthly rate', 'Status'];
    }

    private function query(Carbon $from, Carbon $to)
    {
        return Lease::with(['room.building', 'tenant'])
            ->whereIn('status', [LeaseStatus::Active->value, LeaseStatus::Completed->value, LeaseStatus::Terminated->value])
            ->whereDate('start_date', '<=', $to)
            ->whereDate('end_date', '>=', $from)
            ->orderBy('start_date');
    }

    public function rows(Carbon $from, Carbon $to): array
    {
        return $this->query($from, $to)->get()->map(fn (Lease $l) => [
            $l->room->label(),
            $l->tenant->fullName(),
            $l->start_date->format('M d, Y'),
            $l->end_date->format('M d, Y'),
            $l->rate()->format(),
            $l->status->label(),
        ])->all();
    }

    public function summary(Carbon $from, Carbon $to): array
    {
        $beds = (int) Room::sum('capacity');
        $occupied = (int) Room::sum('occupants');

        return [
            'Leases in period' => (string) $this->query($from, $to)->count(),
            'Beds occupied now' => "{$occupied} of {$beds}",
            'Occupancy rate now' => $beds > 0 ? round($occupied / $beds * 100, 1) . '%' : 'n/a',
        ];
    }
}
