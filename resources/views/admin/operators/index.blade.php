<x-layouts.app title="Operators | JSR Aviation">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted">Marketplace Masters · Supplier Fleet Network</div>
            <h1>Helicopter Operators</h1>
        </div>
        <div class="topbar-actions">
            <a class="button" href="{{ route('admin.operators.create') }}">
                <span>+ Register New Operator</span>
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @can('operators.manage')
        @include('admin.partials.csv-import-card', [
            'title' => 'Bulk Add / Update Operators via CSV',
            'description' => 'Upload a CSV file to bulk create or update operators (matches existing operators by operator_number or email).',
            'importRoute' => route('admin.operators.import'),
            'sampleRoute' => route('admin.operators.import-sample'),
        ])
    @endcan

    <section class="card card-flush">
        <form method="GET" class="filters filters-inline">
            <div style="flex: 1; min-width: 220px;">
                <label for="search">Search Operator</label>
                <input id="search" name="search" value="{{ request('search') }}" placeholder="Search company name, contact, or email...">
            </div>
            <div>
                <label for="city">City</label>
                <select id="city" name="city">
                    <option value="">All cities</option>
                    @foreach($cities as $cityOption)
                        <option value="{{ $cityOption }}" @selected(mb_strtolower(trim((string) request('city'))) === mb_strtolower($cityOption))>
                            {{ $cityOption }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status">Verification Status</label>
                <select id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach(\App\Enums\OperatorStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                            {{ str($status->value)->replace('-', ' ')->title() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button class="button" type="submit">Filter</button>
            @if(request('search') || request('status') || request('city'))
                <a href="{{ route('admin.operators.index') }}" class="button button-secondary">Clear</a>
            @endif
        </form>
    </section>

    <section class="card card-flush" style="margin-top: 20px;">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Operator / ID</th>
                        <th>Status</th>
                        <th>Registered Aircraft</th>
                        <th>Base & Operating Region</th>
                        <th>Contact Person</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($operators as $operator)
                    @php
                        $opStatus = $operator->status->value ?? $operator->status;
                        $badgeClass = match($opStatus) {
                            'verified' => 'badge-success',
                            'pending-verification' => 'badge-warning',
                            'suspended' => 'badge-danger',
                            default => 'badge-neutral',
                        };
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('admin.operators.show', $operator) }}" style="font-weight: 700; color: var(--brand-primary); font-size: 14px;">
                                {{ $operator->company_name }}
                            </a>
                            <div class="muted" style="font-size: 11px;">{{ $operator->operator_number }}</div>
                        </td>
                        <td>
                            <span class="badge {{ $badgeClass }}">
                                {{ str($opStatus)->replace('-', ' ')->title() }}
                            </span>
                        </td>
                        <td>
                            <span style="font-weight: 600;">{{ $operator->aircraft_count }}</span>
                            <span class="muted" style="font-size: 12px;">aircraft</span>
                        </td>
                        <td>
                            <div style="font-size: 13px; font-weight: 500;">{{ $operator->base_location ?: ($operator->city ?: 'National / Multi-base') }}</div>
                            @if($operator->city && ! str_contains(mb_strtolower((string) $operator->base_location), mb_strtolower($operator->city)))
                                <div class="muted" style="font-size: 11px;">City: {{ $operator->city }}</div>
                            @endif
                            <div class="muted" style="font-size: 11px;">
                                {{ is_array($operator->operating_regions) ? implode(', ', array_slice($operator->operating_regions, 0, 3)) : 'All India' }}
                            </div>
                        </td>
                        <td>
                            <div style="font-weight: 500;">{{ $operator->contact_person }}</div>
                            <div class="muted" style="font-size: 12px;">{{ $operator->phone }} · {{ $operator->email }}</div>
                        </td>
                        <td style="text-align: right;">
                            <a class="button button-secondary button-sm" href="{{ route('admin.operators.show', $operator) }}">
                                View Profile →
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <div class="empty-state-icon">🏢</div>
                                <h3>No operators found</h3>
                                <p>No operators match your current query.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($operators->hasPages())
        <div class="card-footer">
            {{ $operators->links() }}
        </div>
        @endif
    </section>
</x-layouts.app>
