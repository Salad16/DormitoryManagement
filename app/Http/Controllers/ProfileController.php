<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Every user can edit their own profile and password. */
class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile.edit', ['user' => auth()->user()]);
    }

    public function update(Request $request, AuditLogger $audit)
    {
        $user = $request->user();
        $tenant = $user->isTenant() ? $user->tenant : null;
        $rules = [
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'birthdate' => ['nullable', 'date', 'before_or_equal:today'],
            'address' => ['nullable', 'string', 'max:1000'],
            'current_password' => ['nullable', 'required_with:password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];

        if ($tenant !== null) {
            $rules += [
                'first_name' => ['required', 'string', 'max:100'],
                'last_name' => ['required', 'string', 'max:100'],
                'student_no' => ['nullable', 'string', 'max:30', Rule::unique('tenants', 'student_no')->ignore($tenant->id)],
                'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id), Rule::unique('tenants', 'email')->ignore($tenant->id)],
                'guardian_name' => ['nullable', 'string', 'max:255'],
                'guardian_phone' => ['nullable', 'string', 'max:30'],
                'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                'remove_profile_image' => ['sometimes', 'boolean'],
            ];
        } else {
            $rules += [
                'name' => ['required', 'string', 'max:255'],
                'employee_id' => ['nullable', 'string', 'max:50', Rule::unique('users', 'employee_id')->ignore($user->id)],
            ];
        }

        $data = $request->validate($rules);

        if (! empty($data['password'])) {
            if (! Hash::check($data['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => 'Current password is incorrect.']);
            }
            $user->password = $data['password'];
        }
        if ($tenant !== null) {
            $image = $data['profile_image'] ?? null;
            $removeImage = (bool) ($data['remove_profile_image'] ?? false);
            $oldImagePath = $tenant->profile_image_path;
            $tenant->fill([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'student_no' => $data['student_no'] ?? null,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'birthdate' => $data['birthdate'] ?? null,
                'guardian_name' => $data['guardian_name'] ?? null,
                'guardian_phone' => $data['guardian_phone'] ?? null,
                'address' => $data['address'] ?? null,
            ]);

            if ($image !== null) {
                $tenant->profile_image_path = $image->store('tenant-profiles', 'public');
            } elseif ($removeImage) {
                $tenant->profile_image_path = null;
            }
            $tenant->save();

            if (($image !== null || $removeImage) && $oldImagePath !== null) {
                Storage::disk('public')->delete($oldImagePath);
            }

            $data['name'] = trim($tenant->first_name . ' ' . $tenant->last_name);
        } else {
            $user->fill(collect($data)->only(['name', 'email', 'phone', 'birthdate', 'employee_id', 'address'])->all());
        }

        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;
        $user->name = $data['name'];
        $user->save();
        $audit->record('profile.updated', 'Profile updated', $user);

        return back()->with('success', 'Profile updated.');
    }
}
