<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TenantController extends Controller
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function index(Request $request)
    {
        $tenants = Tenant::query()->search($request->q)
            ->when($request->filled('active'), fn ($q) => $q->where('is_active', $request->boolean('active')))
            ->orderBy('last_name')->orderBy('first_name')->paginate(10)->withQueryString();

        return view('tenants.index', compact('tenants'));
    }

    public function create()
    {
        return view('tenants.form', ['tenant' => new Tenant(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $tenant = Tenant::create($this->validated($request));
        $this->audit->record('tenant.created', "Tenant {$tenant->fullName()} registered", $tenant);

        return redirect()->route('tenants.show', $tenant)->with('success', 'Tenant registered.');
    }

    public function show(Tenant $tenant)
    {
        $tenant->load('leases.room.building');

        return view('tenants.show', compact('tenant'));
    }

    public function edit(Tenant $tenant)
    {
        return view('tenants.form', compact('tenant'));
    }

    public function update(Request $request, Tenant $tenant)
    {
        $tenant->update($this->validated($request, $tenant));
        $this->audit->record('tenant.updated', "Tenant {$tenant->fullName()} updated", $tenant);

        return redirect()->route('tenants.show', $tenant)->with('success', 'Tenant updated.');
    }

    public function destroy(Tenant $tenant)
    {
        if ($tenant->leases()->exists()) {
            return back()->with('error', 'Cannot delete a tenant with lease history. Deactivate the tenant instead.');
        }
        $name = $tenant->fullName();
        $tenant->delete();
        $this->audit->record('tenant.deleted', "Tenant {$name} deleted");

        return redirect()->route('tenants.index')->with('success', 'Tenant deleted.');
    }

    private function validated(Request $request, ?Tenant $tenant = null): array
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'student_no' => ['nullable', 'string', 'max:30', Rule::unique('tenants', 'student_no')->ignore($tenant?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('tenants', 'email')->ignore($tenant?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'birthdate' => ['nullable', 'date', 'before_or_equal:today'],
            'address' => ['nullable', 'string', 'max:1000'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
