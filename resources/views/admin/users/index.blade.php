<x-layouts.app title="User Management | JSR Aviation">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted">Administration / Access Control</div>
            <h1>User Accounts & Roles</h1>
        </div>
        <div class="topbar-actions">
            <a class="button" href="{{ route('admin.users.create') }}">+ Add New User</a>
        </div>
    </div>

    <section class="card">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>User Name</th>
                        <th>Email Address</th>
                        <th>Assigned User Type</th>
                        <th>Linked Helicopter Vendor</th>
                        <th>Created</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>
                                <strong>{{ $user->name }}</strong>
                                @if(auth()->id() === $user->id)
                                    <span class="badge badge-neutral" style="font-size: 10px; margin-left: 4px;">You</span>
                                @endif
                            </td>
                            <td>{{ $user->email }}</td>
                            <td>
                                @php
                                    $roleName = $user->roles->first()?->name ?? 'customer';
                                    $badge = match($roleName) {
                                        'super-admin' => 'badge-danger',
                                        'admin' => 'badge-primary',
                                        'sales' => 'badge-success',
                                        'operator' => 'badge-warning',
                                        default => 'badge-neutral',
                                    };
                                    $display = match($roleName) {
                                        'super-admin' => 'Super Admin',
                                        'admin' => 'Admin',
                                        'sales' => 'Sales Person',
                                        'operator' => 'Helicopter Vendor',
                                        'operations' => 'Operations Coordinator',
                                        'accounts' => 'Accounts',
                                        default => 'Customer',
                                    };
                                @endphp
                                <span class="badge {{ $badge }}">{{ $display }}</span>
                            </td>
                            <td>
                                @php $linkedOperator = $user->effectiveOperator(); @endphp
                                @if($linkedOperator)
                                    <a href="{{ route('admin.operators.show', $linkedOperator) }}" style="font-weight: 600; color: var(--brand-primary);">
                                        {{ $linkedOperator->company_name }}
                                    </a>
                                    @if($user->operatorRoleLabel())
                                        <div class="muted" style="font-size: 11px;">Type: {{ $user->operatorRoleLabel() }}</div>
                                    @endif
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td class="muted">{{ $user->created_at->format('d M Y') }}</td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 8px; align-items: center;">
                                    <a class="button button-secondary button-sm" href="{{ route('admin.users.edit', $user) }}">
                                        Edit
                                    </a>

                                    @if(auth()->user()->isSuperAdmin() || (! $user->hasAnyRole(['admin', 'super-admin'])))
                                        <a class="button button-secondary button-sm" href="{{ route('admin.users.edit', $user) }}#password-section" title="Change Password">
                                            🔑 Password
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="muted" style="text-align: center; padding: 32px;">No user accounts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
        <div class="card-footer">
            {{ $users->links() }}
        </div>
        @endif
    </section>

    <!-- Role Permission Guide Card -->
    <section class="card" style="margin-top: 24px; background: #f8fafc;">
        <h2 style="font-size: 16px; margin-bottom: 12px;">Operational Access Hierarchy</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; font-size: 13px;">
            <div style="background: #ffffff; padding: 14px; border: 1px solid var(--border-light); border-radius: 8px;">
                <strong style="color: #991b1b;">Super Admin</strong>
                <p class="muted" style="margin: 4px 0 0; line-height: 1.5;">Complete master access. Set brokerage profit margins, view actual gross profit & vendor costs, and manage all passwords.</p>
            </div>
            <div style="background: #ffffff; padding: 14px; border: 1px solid var(--border-light); border-radius: 8px;">
                <strong style="color: #1e40af;">Admin</strong>
                <p class="muted" style="margin: 4px 0 0; line-height: 1.5;">Full operational flight & fleet management. Cannot change passwords for other Admin accounts; confidential margins hidden.</p>
            </div>
            <div style="background: #ffffff; padding: 14px; border: 1px solid var(--border-light); border-radius: 8px;">
                <strong style="color: #166534;">Sales Person</strong>
                <p class="muted" style="margin: 4px 0 0; line-height: 1.5;">Add helicopter vendors & aircraft, create and track charter orders, and advance customer quotation lifecycle.</p>
            </div>
            <div style="background: #ffffff; padding: 14px; border: 1px solid var(--border-light); border-radius: 8px;">
                <strong style="color: #b45309;">Helicopter Vendor</strong>
                <p class="muted" style="margin: 4px 0 0; line-height: 1.5;">Vendor portal access. View assigned flight requests, manage their registered fleet, approve quotes, and confirm operations.</p>
            </div>
        </div>
    </section>
</x-layouts.app>
