<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->with(['roles', 'operator'])
            ->latest()
            ->paginate(25)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        $operators = Operator::query()->orderBy('company_name')->get();

        return view('admin.users.create', compact('operators'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', Password::defaults()],
            'role' => ['required', 'string', Rule::in([
                UserRole::SuperAdmin->value,
                UserRole::Admin->value,
                UserRole::Sales->value,
                UserRole::Operator->value,
            ])],
            'operator_id' => ['nullable', 'integer', 'exists:operators,id'],
        ]);

        // Security check: Only Super Admin can create another Super Admin
        if ($validated['role'] === UserRole::SuperAdmin->value && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Only Super Admin can create Super Admin accounts.');
        }

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $user->assignRole($validated['role']);

        if ($validated['role'] === UserRole::Operator->value && ! empty($validated['operator_id'])) {
            Operator::query()->whereKey($validated['operator_id'])->update(['user_id' => $user->id]);
        }

        return redirect()->route('admin.users.index')
            ->with('status', "User '{$user->name}' created successfully with role '{$user->roles->first()?->name}'.");
    }

    public function edit(User $user): View
    {
        $operators = Operator::query()->orderBy('company_name')->get();

        return view('admin.users.edit', compact('user', 'operators'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', 'string', Rule::in([
                UserRole::SuperAdmin->value,
                UserRole::Admin->value,
                UserRole::Sales->value,
                UserRole::Operator->value,
            ])],
            'operator_id' => ['nullable', 'integer', 'exists:operators,id'],
        ]);

        // Security check: Only Super Admin can assign or demote Super Admin
        if (($validated['role'] === UserRole::SuperAdmin->value || $user->isSuperAdmin()) && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Only Super Admin can modify Super Admin accounts.');
        }

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        $user->syncRoles([$validated['role']]);

        if ($validated['role'] === UserRole::Operator->value && ! empty($validated['operator_id'])) {
            Operator::query()->where('user_id', $user->id)->update(['user_id' => null]);
            Operator::query()->whereKey($validated['operator_id'])->update(['user_id' => $user->id]);
        }

        return redirect()->route('admin.users.index')
            ->with('status', "User '{$user->name}' updated successfully.");
    }

    /**
     * Password update handler.
     * RULE: Super Admin can change all passwords.
     * Admin can NOT change passwords of Admin or Super Admin accounts.
     */
    public function updatePassword(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        // Enforce rule: Admin cannot change password of Admin or Super Admin user
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Admin->value]) && ! $currentUser->isSuperAdmin()) {
            abort(403, 'Administrators do not have permission to change passwords for Admin or Super Admin users. Contact Super Admin.');
        }

        $passwordField = $request->has('password') ? 'password' : 'new_password';
        $validated = $request->validate([
            $passwordField => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated[$passwordField]),
        ]);

        return redirect()->route('admin.users.index')
            ->with('status', "Password for user '{$user->name}' has been updated.");
    }

    public function changePassword(Request $request, User $user): RedirectResponse
    {
        return $this->updatePassword($request, $user);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->id === $user->id) {
            abort(400, 'You cannot delete your own active account.');
        }

        if ($user->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Only Super Admin can delete Super Admin accounts.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('status', "User '{$user->name}' has been removed.");
    }
}
