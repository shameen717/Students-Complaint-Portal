<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

// Admin only: manage admins, complaint officers and department heads
class StaffController extends Controller
{
    public function index()
    {
        $staff = User::staff()->orderBy('name')->get();

        return view('admin.staff.index', compact('staff'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(config('portal.staff_roles')))],
            'department' => ['nullable', 'required_if:role,department_head', Rule::in(Complaint::departments())],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'department' => $validated['department'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'Staff account created.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($user->isStaff(), 404);

        if ($user->is($request->user())) {
            return back()->withErrors(['staff' => 'You cannot remove your own account.']);
        }

        $user->delete();

        return back()->with('status', 'Staff account removed.');
    }
}
