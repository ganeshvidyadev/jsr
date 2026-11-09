<x-layouts.app title="Customers | AeroBroker India">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted">CRM Masters · Individual & Corporate Accounts</div>
            <h1>Customers</h1>
        </div>
        <div class="topbar-actions">
            <a class="button" href="{{ route('admin.customers.create') }}">
                <span>+ Add New Customer</span>
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <section class="card" style="padding: 20px;">
        <form class="filters" method="GET" style="margin-bottom: 0;">
            <div style="flex: 1; min-width: 240px;">
                <label for="search">Search Customers</label>
                <input id="search" name="search" value="{{ request('search') }}" placeholder="Search by name, company, email, or phone...">
            </div>
            <div>
                <label for="type">Customer Type</label>
                <select id="type" name="type">
                    <option value="">All customer types</option>
                    @foreach(\App\Enums\CustomerType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(request('type') === $type->value)>
                            {{ str($type->value)->replace('-', ' ')->title() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button class="button" type="submit">Filter</button>
            @if(request('search') || request('type'))
                <a class="button button-secondary" href="{{ route('admin.customers.index') }}">Clear</a>
            @endif
        </form>
    </section>

    <section class="card" style="margin-top: 20px; padding: 0; overflow: hidden;">
        <div class="table-scroll" style="margin: 0; border: none; border-radius: 0;">
            <table>
                <thead>
                    <tr>
                        <th>Client Name / Company</th>
                        <th>Type</th>
                        <th>Contact Information</th>
                        <th>Location</th>
                        <th>Account Manager</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                    <tr>
                        <td>
                            <a href="{{ route('admin.customers.show', $customer) }}" style="font-weight: 700; color: var(--brand-primary); font-size: 14px;">
                                {{ $customer->first_name }} {{ $customer->last_name }}
                            </a>
                            @if($customer->company)
                                <div class="muted" style="font-size: 12px; margin-top: 2px;">🏢 {{ $customer->company }}</div>
                            @endif
                            <div class="muted" style="font-size: 11px;">{{ $customer->customer_number }}</div>
                        </td>
                        <td>
                            <span class="badge badge-neutral" style="font-size: 11.5px;">
                                {{ str($customer->customer_type->value)->replace('-', ' ')->title() }}
                            </span>
                        </td>
                        <td>
                            <div style="font-weight: 500;">📞 {{ $customer->phone }}</div>
                            @if($customer->email)
                                <div class="muted" style="font-size: 12px;">✉️ {{ $customer->email }}</div>
                            @endif
                        </td>
                        <td>
                            <div style="font-size: 13px;">{{ $customer->city ?: 'City not set' }}</div>
                            <div class="muted" style="font-size: 11px;">{{ $customer->state ?? $customer->country }}</div>
                        </td>
                        <td>
                            @if($customer->assignedSalesUser)
                                <span class="badge badge-info">{{ $customer->assignedSalesUser->name }}</span>
                            @else
                                <span class="muted" style="font-size: 12px;">Unassigned</span>
                            @endif
                        </td>
                        <td style="text-align: right;">
                            <a class="button button-secondary button-sm" href="{{ route('admin.customers.show', $customer) }}">
                                View Profile →
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <div class="empty-state-icon">👥</div>
                                <h3>No customers found</h3>
                                <p>No customer records match your filter criteria.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($customers->hasPages())
        <div style="padding: 16px 20px; border-top: 1px solid var(--border-light); background: var(--bg-subtle);">
            {{ $customers->links() }}
        </div>
        @endif
    </section>
</x-layouts.app>
