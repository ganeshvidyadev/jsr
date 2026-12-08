<x-layouts.app title="Aircraft Fleet | JSR Aviation">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted">Marketplace Masters · Verified Helicopter Fleet</div>
            <h1>Aircraft Fleet</h1>
        </div>
        <div class="topbar-actions">
            <a class="button" href="{{ route('admin.aircraft.create') }}">
                <span>+ Register New Aircraft</span>
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @can('aircraft.manage')
        @include('admin.partials.csv-import-card', [
            'title' => 'Bulk Add / Update Aircraft Fleet via CSV',
            'description' => 'Upload a CSV file to bulk create or update aircraft by registration_number (operator matched by operator_number, email, or company_name).',
            'importRoute' => route('admin.aircraft.import'),
            'sampleRoute' => route('admin.aircraft.import-sample'),
        ])
    @endcan

    <section class="card card-flush">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Registration / Model</th>
                        <th>Operator</th>
                        <th>Capacity & Limits</th>
                        <th>Performance Specs</th>
                        <th>Base Location</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($aircraft as $item)
                    <tr>
                        <td>
                            <a href="{{ route('admin.aircraft.show', $item) }}" style="font-weight: 700; color: var(--brand-primary); font-size: 14px;">
                                {{ $item->registration_number }}
                            </a>
                            <div style="font-weight: 500; font-size: 13px;">{{ $item->type->name ?? 'Helicopter' }}</div>
                        </td>
                        <td>
                            <div style="font-weight: 500;">{{ $item->operator->company_name ?? 'Unassigned' }}</div>
                            <div class="muted" style="font-size: 11px;">{{ $item->operator->operator_number ?? '' }}</div>
                        </td>
                        <td>
                            <div><strong>{{ $item->passenger_capacity }}</strong> seats</div>
                            <div class="muted" style="font-size: 12px;">Crew: {{ $item->crew_capacity }}</div>
                        </td>
                        <td>
                            @if($item->cruise_speed_kmh)
                                <div>Speed: <strong>{{ $item->cruise_speed_kmh }} km/h</strong></div>
                            @endif
                            @if($item->range_km)
                                <div class="muted" style="font-size: 12px;">Range: {{ $item->range_km }} km</div>
                            @endif
                            @if($item->hourly_price)
                                <div style="font-size: 11.5px; font-weight: 600; color: var(--brand-primary); margin-top: 2px;">
                                    INR {{ number_format((float) $item->hourly_price, 2) }} / hr
                                </div>
                            @endif
                        </td>
                        <td>
                            <div style="font-size: 13px;">{{ $item->base_location ?: 'Not specified' }}</div>
                        </td>
                        <td>
                            @php
                                $badgeClass = match($item->status->value ?? $item->status) {
                                    'active' => 'badge-success',
                                    'maintenance' => 'badge-warning',
                                    default => 'badge-neutral',
                                };
                            @endphp
                            <span class="badge {{ $badgeClass }}">
                                {{ str($item->status->value ?? $item->status)->title() }}
                            </span>
                        </td>
                        <td style="text-align: right;">
                            <a class="button button-secondary button-sm" href="{{ route('admin.aircraft.show', $item) }}">
                                View →
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <div class="empty-state-icon">🚁</div>
                                <h3>No aircraft registered</h3>
                                <p>No aircraft in the database. Add your first helicopter to the fleet.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($aircraft->hasPages())
        <div class="card-footer">
            {{ $aircraft->links() }}
        </div>
        @endif
    </section>
</x-layouts.app>
