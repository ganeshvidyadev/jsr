<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OperatorUserRole;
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
            ->with(['roles', 'operator', 'assignedOperator'])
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
            'operator_role' => ['nullable', Rule::enum(OperatorUserRole::class)],
        ]);

        // Security check: Only Super Admin can create another Super Admin
        if ($validated['role'] === UserRole::SuperAdmin->value && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Only Super Admin can create Super Admin accounts.');
        }

        $isOperator = $validated['role'] === UserRole::Operator->value;
        $operatorId = $isOperator && ! empty($validated['operator_id']) ? (int) $validated['operator_id'] : null;

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'operator_id' => $operatorId,
            'operator_role' => $isOperator ? ($validated['operator_role'] ?? OperatorUserRole::Admin->value) : null,
        ]);

        $user->assignRole($validated['role']);

        if ($operatorId) {
            Operator::query()->whereKey($operatorId)->whereNull('user_id')->update(['user_id' => $user->id]);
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
            'operator_role' => ['nullable', Rule::enum(OperatorUserRole::class)],
        ]);

        // Security check: Only Super Admin can assign or demote Super Admin
        if (($validated['role'] === UserRole::SuperAdmin->value || $user->isSuperAdmin()) && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Only Super Admin can modify Super Admin accounts.');
        }

        $isOperator = $validated['role'] === UserRole::Operator->value;
        $operatorId = $isOperator && ! empty($validated['operator_id']) ? (int) $validated['operator_id'] : null;

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'operator_id' => $operatorId,
            'operator_role' => $isOperator ? ($validated['operator_role'] ?? OperatorUserRole::Admin->value) : null,
        ]);

        $user->syncRoles([$validated['role']]);

        if (! $isOperator || ($operatorId && Operator::query()->where('user_id', $user->id)->where('id', '!=', $operatorId)->exists())) {
            Operator::query()->where('user_id', $user->id)->update(['user_id' => null]);
        }
        if ($operatorId) {
            Operator::query()->whereKey($operatorId)->whereNull('user_id')->update(['user_id' => $user->id]);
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
