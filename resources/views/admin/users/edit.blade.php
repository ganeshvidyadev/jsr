<x-layouts.app title="Edit User | JSR Aviation">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted"><a href="{{ route('admin.users.index') }}" style="color: var(--text-muted);">← Users</a> / {{ $user->name }}</div>
            <h1>Edit User Account</h1>
        </div>
        <div class="topbar-actions">
            @if(auth()->id() !== $user->id && (auth()->user()->isSuperAdmin() || ! $user->isSuperAdmin()))
                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Are you sure you want to delete this user?');">
                    @csrf
                    @method('DELETE')
                    <button class="button button-danger button-sm" type="submit">Delete User</button>
                </form>
            @endif
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px; align-items: start;">
        <!-- Account Details Form -->
        <section class="card">
            <h2>User Details & Role</h2>
            <form method="POST" action="{{ route('admin.users.update', $user) }}" style="margin-top: 18px;">
                @csrf
                @method('PUT')

                <div style="display: grid; gap: 18px;">
                    <div>
                        <label for="name">Full Name *</label>
                        <input id="name" name="name" type="text" required value="{{ old('name', $user->name) }}">
                        @error('name') <div class="error-msg" style="color: #dc2626; font-size: 12px; margin-top: 4px;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="email">Email Address *</label>
                        <input id="email" name="email" type="email" required value="{{ old('email', $user->email) }}">
                        @error('email') <div class="error-msg" style="color: #dc2626; font-size: 12px; margin-top: 4px;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="role">User Type / Role *</label>
                        @php($currentRole = $user->roles->first()?->name ?? 'customer')
                        <select id="role" name="role" required onchange="toggleVendorSelect(this.value)">
                            @if(auth()->user()->isSuperAdmin())
                                <option value="super-admin" @selected(old('role', $currentRole) === 'super-admin')>Super Admin (Full Access + Margin Control)</option>
                            @endif
                            <option value="admin" @selected(old('role', $currentRole) === 'admin')>Admin (Operational Command)</option>
                            <option value="sales" @selected(old('role', $currentRole) === 'sales')>Sales Person (Manage Vendors, Fleet & Orders)</option>
                            <option value="operator" @selected(old('role', $currentRole) === 'operator')>Helicopter Vendor (Operator Portal)</option>
                        </select>
                        @error('role') <div class="error-msg" style="color: #dc2626; font-size: 12px; margin-top: 4px;">{{ $message }}</div> @enderror
                    </div>

                    <div id="vendor-picker" style="display: {{ old('role', $currentRole) === 'operator' ? 'block' : 'none' }};">
                        <label for="operator_id">Link to Helicopter Vendor Company</label>
                        <select id="operator_id" name="operator_id">
                            <option value="">— Select Registered Vendor / Operator —</option>
                            @foreach($operators as $operator)
                                <option value="{{ $operator->id }}" @selected(old('operator_id', $user->effectiveOperatorId()) == $operator->id)>
                                    {{ $operator->company_name }} ({{ $operator->base_location ?: 'India' }})
                                </option>
                            @endforeach
                        </select>
                        <div style="margin-top: 12px;">
                            <label for="operator_role">Operator User Type</label>
                            <select id="operator_role" name="operator_role">
                                @foreach(\App\Enums\OperatorUserRole::cases() as $opRole)
                                    <option value="{{ $opRole->value }}" @selected(old('operator_role', $user->operator_role?->value ?? 'admin') === $opRole->value)>
                                        {{ $opRole->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div style="margin-top: 10px;">
                        <button class="button" type="submit">Save Changes</button>
                    </div>
                </div>
            </form>
        </section>

        <!-- Change Password Card with RBAC enforcement -->
        <section class="card" id="password-section">
            <h2>Change Password</h2>
            
            @php($canChange = auth()->user()->canChangePasswordFor($user))

            @if(! $canChange)
                <div style="background: #fffbeb; border-left: 4px solid #f59e0b; padding: 14px; font-size: 13px; color: #92400e; border-radius: 0 6px 6px 0; margin-top: 14px; line-height: 1.5;">
                    <strong>Access Restricted:</strong> As an Administrator, you cannot change the password of another Admin or Super Admin user. This action requires Super Admin authorization.
                </div>
            @else
                <p class="muted" style="font-size: 13px; margin: 4px 0 16px;">Set a new secure password for this user account (minimum 8 characters).</p>
                <form method="POST" action="{{ route('admin.users.password', $user) }}">
                    @csrf

                    <div style="display: grid; gap: 16px;">
                        <div>
                            <label for="new_password">New Password *</label>
                            <input id="new_password" name="new_password" type="password" required minlength="8" placeholder="••••••••••••">
                            @error('new_password') <div class="error-msg" style="color: #dc2626; font-size: 12px; margin-top: 4px;">{{ $message }}</div> @enderror
                        </div>

                        <div>
                            <label for="new_password_confirmation">Confirm New Password *</label>
                            <input id="new_password_confirmation" name="new_password_confirmation" type="password" required minlength="8" placeholder="••••••••••••">
                        </div>

                        <div style="margin-top: 6px;">
                            <button class="button button-secondary" type="submit">Update Password</button>
                        </div>
                    </div>
                </form>
            @endif
        </section>
    </div>

    @push('scripts')
    <script>
        function toggleVendorSelect(role) {
            document.getElementById('vendor-picker').style.display = (role === 'operator') ? 'block' : 'none';
        }
    </script>
    @endpush
</x-layouts.app>
