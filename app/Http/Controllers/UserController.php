<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** User Management module (admin only): accounts, roles, activate / deactivate. */
class UserController extends Controller
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")))
            ->when($request->role, fn ($q, $r) => $q->where('role', $r))
            ->when($request->filled('active'), fn ($q) => $q->where('is_active', $request->boolean('active')))
            ->orderBy('name')->paginate(10)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['role' => UserRole::Staff, 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in([UserRole::Admin->value, UserRole::Staff->value])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $user = User::create($data + ['is_active' => true]);
        $this->audit->record('user.created', "User {$user->email} created as {$user->role->label()}", $user);

        return redirect()->route('users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => [$user->isTenant() ? 'nullable' : 'required', Rule::in([UserRole::Admin->value, UserRole::Staff->value])],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if ($user->isTenant()) {
            unset($data['role']); // tenant accounts keep their role
        }

        if ($user->id === auth()->id() && ($data['role'] ?? null) !== UserRole::Admin->value) {
            return back()->withInput()->with('error', 'You cannot remove your own administrator role.');
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);
        $this->audit->record('user.updated', "User {$user->email} updated", $user);

        return redirect()->route('users.index')->with('success', 'User updated.');
    }

    public function toggle(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }
        $user->update(['is_active' => ! $user->is_active]);
        $this->audit->record($user->is_active ? 'user.activated' : 'user.deactivated', "User {$user->email} " . ($user->is_active ? 'activated' : 'deactivated'), $user);

        return back()->with('success', 'User ' . ($user->is_active ? 'activated.' : 'deactivated.'));
    }
}
