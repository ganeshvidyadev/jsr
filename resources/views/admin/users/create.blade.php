<x-layouts.app title="Create User | JSR Aviation">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted"><a href="{{ route('admin.users.index') }}" style="color: var(--text-muted);">← Users</a> / New</div>
            <h1>Create User Account</h1>
        </div>
    </div>

    <div style="max-width: 680px;">
        <section class="card">
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf

                <div style="display: grid; gap: 18px;">
                    <div>
                        <label for="name">Full Name *</label>
                        <input id="name" name="name" type="text" required value="{{ old('name') }}" placeholder="e.g. Ramesh Sharma">
                        @error('name') <div class="error-msg" style="color: #dc2626; font-size: 12px; margin-top: 4px;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="email">Work Email Address *</label>
                        <input id="email" name="email" type="email" required value="{{ old('email') }}" placeholder="user@jsraviation.com">
                        @error('email') <div class="error-msg" style="color: #dc2626; font-size: 12px; margin-top: 4px;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="password">Account Password *</label>
                        <input id="password" name="password" type="password" required placeholder="Minimum 8 characters">
                        @error('password') <div class="error-msg" style="color: #dc2626; font-size: 12px; margin-top: 4px;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="role">User Type / Role *</label>
                        <select id="role" name="role" required onchange="toggleVendorSelect(this.value)">
                            @if(auth()->user()->isSuperAdmin())
                                <option value="super-admin" @selected(old('role') === 'super-admin')>Super Admin (Full Access + Profit Margin Control)</option>
                            @endif
                            <option value="admin" @selected(old('role') === 'admin')>Admin (Operational Command)</option>
                            <option value="sales" @selected(old('role') === 'sales')>Sales Person (Manage Vendors, Fleet & Orders)</option>
                            <option value="operator" @selected(old('role') === 'operator')>Helicopter Vendor (Operator Portal)</option>
                        </select>
                        @error('role') <div class="error-msg" style="color: #dc2626; font-size: 12px; margin-top: 4px;">{{ $message }}</div> @enderror
                    </div>

                    <div id="vendor-picker" style="display: {{ old('role') === 'operator' ? 'block' : 'none' }};">
                        <label for="operator_id">Link to Helicopter Vendor Company</label>
                        <select id="operator_id" name="operator_id">
                            <option value="">— Select Registered Vendor / Operator —</option>
                            @foreach($operators as $operator)
                                <option value="{{ $operator->id }}" @selected(old('operator_id') == $operator->id)>
                                    {{ $operator->company_name }} ({{ $operator->base_location ?: 'India' }})
                                </option>
                            @endforeach
                        </select>
                        <div style="margin-top: 12px;">
                            <label for="operator_role">Operator User Type</label>
                            <select id="operator_role" name="operator_role">
                                @foreach(\App\Enums\OperatorUserRole::cases() as $opRole)
                                    <option value="{{ $opRole->value }}" @selected(old('operator_role', 'admin') === $opRole->value)>
                                        {{ $opRole->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <p class="muted" style="font-size: 12px; margin: 4px 0 0;">Multiple users can belong to one operator with Admin, Manager, or Sales Person role.</p>
                    </div>

                    <div style="margin-top: 10px; display: flex; gap: 12px; align-items: center;">
                        <button class="button" type="submit">Create User Account</button>
                        <a class="button button-secondary" href="{{ route('admin.users.index') }}">Cancel</a>
                    </div>
                </div>
            </form>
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
