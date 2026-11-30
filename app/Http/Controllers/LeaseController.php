<?php

namespace App\Http\Controllers;

use App\Enums\LeaseStatus;
use App\Http\Controllers\Concerns\HandlesBusinessRules;
use App\Models\Lease;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\LeaseService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Thin controller: validation + HTTP only. The rules live in LeaseService / Lease / Room. */
class LeaseController extends Controller
{
    use HandlesBusinessRules;

    public function __construct(private LeaseService $leases)
    {
    }

    public function index(Request $request)
    {
        $leases = Lease::with('tenant', 'room.building')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $t) => $q->whereHas('tenant', fn ($w) => $w->search($t)))
            ->latest()->paginate(10)->withQueryString();

        return view('leases.index', ['leases' => $leases, 'statuses' => LeaseStatus::cases()]);
    }

    public function create()
    {
        return view('leases.create', [
            'tenants' => Tenant::where('is_active', true)->orderBy('last_name')->get(),
            'rooms' => Room::with('building')->where('status', Room::STATUS_AVAILABLE)->orderBy('building_id')->orderBy('room_number')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tenant_id' => ['required', 'exists:tenants,id'],
            'room_id' => ['required', 'exists:rooms,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'monthly_rate' => ['nullable', 'numeric', 'min:0'],
            'deposit' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        return $this->attempt(
            fn () => $this->leases->initiate($data, $request->user()),
            fn (Lease $l) => route('leases.show', $l),
            'Lease created (pending). Activate it when the tenant moves in.'
        );
    }

    public function show(Lease $lease)
    {
        $lease->load('tenant', 'room.building', 'invoices', 'creator');

        return view('leases.show', compact('lease'));
    }

    public function activate(Request $request, Lease $lease)
    {
        return $this->attempt(fn () => $this->leases->activate($lease, $request->user()), route('leases.show', $lease), 'Tenant moved in; lease is active.');
    }

    public function complete(Request $request, Lease $lease)
    {
        return $this->attempt(fn () => $this->leases->complete($lease, $request->user()), route('leases.show', $lease), 'Lease completed; bed released.');
    }

    public function cancel(Request $request, Lease $lease)
    {
        return $this->attempt(fn () => $this->leases->cancel($lease, $request->user()), route('leases.show', $lease), 'Lease cancelled.');
    }

    public function terminate(Request $request, Lease $lease)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return $this->attempt(fn () => $this->leases->terminate($lease, $data['reason'], $request->user()), route('leases.show', $lease), 'Lease terminated.');
    }
}
