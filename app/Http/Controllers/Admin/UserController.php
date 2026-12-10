<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with(['roles', 'supplier'])->paginate(15);
        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        $suppliers = Supplier::orderBy('name')->get();
        return view('admin.users.create', compact('suppliers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => 'required|string|in:admin,engineering,quality_engineer,production,supplier,operator,viewer',
            'supplier_id' => 'nullable|exists:suppliers,id',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'supplier_id' => $request->supplier_id,
        ]);

        if ($roleModel = Role::where('name', $request->role)->first()) {
            $user->roles()->sync([$roleModel->id]);
        }

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    public function show(User $user)
    {
        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $suppliers = Supplier::orderBy('name')->get();
        return view('admin.users.edit', compact('user', 'suppliers'));
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'role' => 'required|string|in:admin,engineering,quality_engineer,production,supplier,operator,viewer',
            'supplier_id' => 'nullable|exists:suppliers,id',
        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'supplier_id' => $request->supplier_id,
        ]);

        if ($roleModel = Role::where('name', $request->role)->first()) {
            $user->roles()->sync([$roleModel->id]);
        }

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    /**
     * Update the specified user's password by an administrator.
     */
    public function updatePassword(Request $request, User $user, AuditService $audit)
    {
        $validated = $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $audit->log(
            action: 'password_changed_by_admin',
            entityType: 'User',
            entityId: $user->id,
            reason: 'Administrator updated user password',
        );

        return redirect()
            ->route('admin.users.edit', $user)
            ->with('success', "Password updated successfully for {$user->name}.");
    }
}
