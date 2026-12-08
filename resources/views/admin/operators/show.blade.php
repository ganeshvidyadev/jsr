<x-layouts.app title="{{ $operator->company_name }} | Operator Profile">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted"><a href="{{ route('admin.operators.index') }}" style="color: var(--text-muted);">← Operators</a> / {{ $operator->operator_number }}</div>
            <h1>{{ $operator->company_name }}</h1>
        </div>
        <div class="topbar-actions">
            @php
                $opStatus = $operator->status->value ?? $operator->status;
                $badgeClass = match($opStatus) {
                    'verified' => 'badge-success',
                    'pending-verification' => 'badge-warning',
                    'suspended' => 'badge-danger',
                    default => 'badge-neutral',
                };
            @endphp
            <span class="badge {{ $badgeClass }}" style="font-size: 13px; padding: 6px 14px;">
                {{ str($opStatus)->replace('-', ' ')->title() }}
            </span>
            <a class="button button-secondary" href="{{ route('admin.operators.edit', $operator) }}">
                Edit Operator Profile
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)<p style="margin: 0;">{{ $error }}</p>@endforeach
        </div>
    @endif

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; align-items: start;">
        <div>
            <!-- Operator Details Card -->
            <section class="card">
                <h2>Corporate & Aviation Profile</h2>
                <div class="detail-grid">
                    <div>
                        <span class="muted" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Legal Details</span>
                        <div style="font-size: 15px; font-weight: 600; margin-top: 4px;">{{ $operator->legal_name ?: $operator->company_name }}</div>
                        <div class="muted" style="font-size: 12.5px; margin-top: 2px;">
                            GST: {{ $operator->gst_number ?: 'Not registered' }}<br>
                            Website: @if($operator->website)<a href="{{ $operator->website }}" target="_blank">{{ $operator->website }}</a>@else None @endif
                        </div>
                    </div>

                    <div>
                        <span class="muted" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Key Contacts</span>
                        <div style="font-size: 14px; font-weight: 600; margin-top: 4px;">{{ $operator->contact_person }}</div>
                        <div class="muted" style="font-size: 12.5px; margin-top: 2px;">
                            📞 {{ $operator->phone }}<br>
                            ✉️ <a href="mailto:{{ $operator->email }}">{{ $operator->email }}</a>
                            @if($operator->emergency_contact) · Emergency: {{ $operator->emergency_contact }} @endif
                        </div>
                    </div>

                    <div>
                        <span class="muted" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Operating Base & Regions</span>
                        <div style="font-size: 14px; font-weight: 500; margin-top: 4px;">Base: <strong>{{ $operator->base_location ?: 'Not specified' }}</strong></div>
                        <div class="muted" style="font-size: 12px; margin-top: 2px;">
                            {{ is_array($operator->operating_regions) ? implode(', ', $operator->operating_regions) : 'India' }}
                        </div>
                    </div>

                    <div>
                        <span class="muted" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Commercial Terms</span>
                        <div style="font-size: 13px; color: var(--text-secondary); margin-top: 4px;">
                            Payment Terms: {{ $operator->payment_terms ?: 'Standard billing terms' }}
                        </div>
                    </div>
                </div>

                @if($operator->notes || $operator->aviation_approval_details || $operator->insurance_information)
                <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border-light); font-size: 13.5px;">
                    @if($operator->aviation_approval_details)
                        <div style="margin-bottom: 10px;">
                            <strong style="font-size: 12px; text-transform: uppercase; color: var(--text-muted);">DGCA & Aviation Approvals:</strong>
                            <div class="preserve-lines" style="margin-top: 4px; color: var(--text-secondary);">{{ $operator->aviation_approval_details }}</div>
                        </div>
                    @endif
                    @if($operator->insurance_information)
                        <div style="margin-bottom: 10px;">
                            <strong style="font-size: 12px; text-transform: uppercase; color: var(--text-muted);">Aviation Insurance:</strong>
                            <div class="preserve-lines" style="margin-top: 4px; color: var(--text-secondary);">{{ $operator->insurance_information }}</div>
                        </div>
                    @endif
                    @if($operator->notes)
                        <div>
                            <strong style="font-size: 12px; text-transform: uppercase; color: var(--text-muted);">Internal Operational Notes:</strong>
                            <div class="preserve-lines" style="margin-top: 4px; color: var(--text-secondary); background: var(--bg-muted); padding: 10px 14px; border-radius: 6px;">{{ $operator->notes }}</div>
                        </div>
                    @endif
                </div>
                @endif
            </section>

            <!-- Fleet Registered Card -->
            <section class="card" style="margin-top: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                    <h2 style="margin: 0;">Registered Aircraft Fleet ({{ $operator->aircraft->count() }})</h2>
                    <a href="{{ route('admin.aircraft.create') }}" class="button button-secondary button-sm">+ Add Aircraft</a>
                </div>

                <div class="table-scroll" style="margin-top: 0;">
                    <table>
                        <thead>
                            <tr>
                                <th>Registration</th>
                                <th>Helicopter Model</th>
                                <th>Capacity</th>
                                <th>Status</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($operator->aircraft as $aircraft)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.aircraft.show', $aircraft) }}" style="font-weight: 700; color: var(--brand-primary);">
                                        {{ $aircraft->registration_number }}
                                    </a>
                                </td>
                                <td style="font-weight: 500;">{{ $aircraft->type->name ?? 'Helicopter' }}</td>
                                <td>{{ $aircraft->passenger_capacity }} passengers</td>
                                <td>
                                    <span class="badge {{ $aircraft->status->value === 'active' ? 'badge-success' : 'badge-neutral' }}">
                                        {{ str($aircraft->status->value)->title() }}
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <a class="button button-secondary button-sm" href="{{ route('admin.aircraft.show', $aircraft) }}">View</a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="muted" style="text-align: center; padding: 24px;">No aircraft registered.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Operator Portal Team Users Card -->
            <section class="card" style="margin-top: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <div>
                        <h2 style="margin: 0;">Operator Portal Users ({{ $operator->portalUsers()->count() }})</h2>
                        <p class="muted" style="margin: 4px 0 0; font-size: 13px;">Add multiple portal users for this operator with Admin, Manager, or Sales Person roles.</p>
                    </div>
                </div>

                @php $portalUsers = $operator->portalUsers(); @endphp
                <div class="table-scroll" style="margin-top: 0;">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Operator User Type</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($portalUsers as $opUser)
                                <tr>
                                    <td style="font-weight: 600;">{{ $opUser->name }}</td>
                                    <td>{{ $opUser->email }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.operators.users.update', [$operator, $opUser]) }}" style="display: inline-flex; gap: 6px; align-items: center;">
                                            @csrf
                                            @method('PATCH')
                                            <select name="operator_role" style="width: auto; padding: 4px 8px; font-size: 12.5px;">
                                                @foreach(\App\Enums\OperatorUserRole::cases() as $opRole)
                                                    <option value="{{ $opRole->value }}" @selected(($opUser->operator_role?->value ?? 'admin') === $opRole->value)>
                                                        {{ $opRole->label() }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="button button-secondary button-sm">Save</button>
                                        </form>
                                    </td>
                                    <td style="text-align: right;">
                                        <form method="POST" action="{{ route('admin.operators.users.destroy', [$operator, $opUser]) }}" style="display: inline;" onsubmit="return confirm('Remove this user from {{ $operator->company_name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="button button-danger button-sm">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="muted" style="text-align: center; padding: 20px;">No portal users linked yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if(auth()->user()?->can('users.manage') || auth()->user()?->can('operators.manage'))
                    <form method="POST" action="{{ route('admin.operators.users.store', $operator) }}" style="margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--border-light);">
                        @csrf
                        <h3 style="font-size: 14px; margin: 0 0 12px;">+ Add Operator Team User</h3>
                        <div class="form-grid">
                            <div>
                                <label for="op_user_name">Full Name *</label>
                                <input id="op_user_name" name="name" required placeholder="e.g. Vikram Singh">
                            </div>
                            <div>
                                <label for="op_user_email">Email Address *</label>
                                <input id="op_user_email" name="email" type="email" required placeholder="vikram@operator.com">
                            </div>
                            <div>
                                <label for="op_user_password">Password *</label>
                                <input id="op_user_password" name="password" type="password" required minlength="8" placeholder="Minimum 8 characters">
                            </div>
                            <div>
                                <label for="op_user_role">Operator User Type *</label>
                                <select id="op_user_role" name="operator_role" required>
                                    @foreach(\App\Enums\OperatorUserRole::cases() as $opRole)
                                        <option value="{{ $opRole->value }}">{{ $opRole->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div style="margin-top: 12px; display: flex; justify-content: flex-end;">
                            <button type="submit" class="button button-sm">Add Operator User</button>
                        </div>
                    </form>
                @endif
            </section>
        </div>

        <!-- Right Column: Verification & History -->
        <div>
            @can('operators.verify')
            @if(($operator->status->value ?? $operator->status) !== \App\Enums\OperatorStatus::Verified->value)
            <section class="card" style="border-left: 4px solid #f59e0b;">
                <h2>Verify operator</h2>
                <p class="muted" style="font-size: 13px;">Confirm that DGCA Air Operator Certificate (AOC/NSOP), hull & third-party insurance, and pilot credentials have been inspected.</p>
                <form method="POST" action="{{ route('admin.operators.verify', $operator) }}" style="margin-top: 14px;">
                    @csrf
                    @method('PATCH')
                    <div style="margin-bottom: 12px;">
                        <label for="verify-notes">Verification Evidence / Audit Note *</label>
                        <input id="verify-notes" name="notes" required minlength="5" placeholder="Document reference or verification note...">
                    </div>
                    <button class="button" style="width: 100%;" type="submit">Verify operator</button>
                </form>
            </section>
            @else
            <section class="card" style="border-left: 4px solid #10b981;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 24px; color: #10b981;">✓</span>
                    <div>
                        <strong style="font-size: 15px; color: #065f46;">Verified Operator</strong>
                        <div class="muted" style="font-size: 12px;">Authorized for charter quote assignment</div>
                    </div>
                </div>
                @if($operator->verified_at)
                    <div class="muted" style="font-size: 12px; margin-top: 8px;">
                        Verified on {{ $operator->verified_at->format('d M Y, H:i') }}
                    </div>
                @endif
            </section>
            @endif
            @endcan

            <!-- Status History Timeline -->
            <section class="card" style="margin-top: 20px;">
                <h2>Status History</h2>
                <div style="display: grid; gap: 12px; margin-top: 12px;">
                    @forelse($operator->statusHistories as $history)
                    <div style="padding-left: 12px; border-left: 3px solid var(--brand-blue);">
                        <div style="font-size: 13px; font-weight: 600;">
                            {{ str($history->to_status)->replace('-', ' ')->title() }}
                        </div>
                        <div class="muted" style="font-size: 11.5px;">
                            {{ $history->created_at->format('d M Y H:i') }} · {{ $history->changedBy?->name ?? 'System' }}
                        </div>
                        @if($history->notes)
                            <div style="font-size: 12px; color: var(--text-secondary); margin-top: 2px;">
                                "{{ $history->notes }}"
                            </div>
                        @endif
                    </div>
                    @empty
                    <p class="muted" style="font-size: 13px;">No history records.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
