<x-layouts.app title="{{ $aircraft->registration_number }} | Helicopter Specifications">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted"><a href="{{ route('admin.aircraft.index') }}" style="color: var(--text-muted);">← Aircraft Fleet</a> / {{ $aircraft->registration_number }}</div>
            <h1>{{ $aircraft->registration_number }} — {{ $aircraft->type->name }}</h1>
        </div>
        <div class="topbar-actions">
            @php
                $badgeClass = match($aircraft->status->value ?? $aircraft->status) {
                    'active' => 'badge-success',
                    'maintenance' => 'badge-warning',
                    default => 'badge-neutral',
                };
            @endphp
            <span class="badge {{ $badgeClass }}" style="font-size: 13px; padding: 6px 14px;">
                {{ str($aircraft->status->value ?? $aircraft->status)->title() }}
            </span>
            <a class="button button-secondary" href="{{ route('admin.aircraft.edit', $aircraft) }}">
                Edit Helicopter
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; align-items: start;">
        <div>
            <!-- Aircraft Specifications Card -->
            <section class="card">
                <h2>Helicopter Specifications</h2>
                <div class="detail-grid">
                    <div>
                        <span class="muted" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Operator / Owner</span>
                        <div style="font-size: 15px; font-weight: 600; margin-top: 4px;">
                            <a href="{{ route('admin.operators.show', $aircraft->operator) }}" style="color: var(--brand-primary);">
                                {{ $aircraft->operator->company_name }}
                            </a>
                        </div>
                        <div class="muted" style="font-size: 12px; margin-top: 2px;">
                            Operator ID: {{ $aircraft->operator->operator_number }}
                        </div>
                    </div>

                    <div>
                        <span class="muted" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Capacity & Cabin</span>
                        <div style="font-size: 14px; font-weight: 600; margin-top: 4px;">
                            {{ $aircraft->passenger_capacity }} Passengers · {{ $aircraft->crew_capacity }} Crew
                        </div>
                        <div class="muted" style="font-size: 12px; margin-top: 2px;">
                            Baggage: {{ $aircraft->baggage_capacity ?: 'Standard soft luggage' }}
                        </div>
                    </div>

                    <div>
                        <span class="muted" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Performance</span>
                        <div style="font-size: 14px; margin-top: 4px;">
                            Cruise Speed: <strong>{{ $aircraft->cruise_speed_kmh ?: 'N/A' }} km/h</strong><br>
                            Maximum Range: <strong>{{ $aircraft->range_km ?: 'N/A' }} km</strong>
                        </div>
                    </div>

                    <div>
                        <span class="muted" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Commercial Pricing & Base</span>
                        <div style="font-size: 14px; margin-top: 4px;">
                            Base: <strong>{{ $aircraft->base_location ?: 'Not set' }}</strong><br>
                            @if($aircraft->hourly_price)
                                Hourly Charter Rate: <strong>INR {{ number_format((float) $aircraft->hourly_price, 2) }}</strong><br>
                                @if((float) $aircraft->fuel_surcharge_per_hour > 0)
                                    Fuel Surcharge: <strong>+ INR {{ number_format((float) $aircraft->fuel_surcharge_per_hour, 2) }} / hr</strong><br>
                                    Effective Rate: <strong>INR {{ number_format((float) $aircraft->effectiveHourlyPrice(), 2) }} / hr</strong><br>
                                @endif
                                Minimum Billable: <strong>{{ $aircraft->minimum_hours ?? '1' }} hrs</strong><br>
                            @endif
                            @if($aircraft->crew_halt_charge)
                                Crew Halt: <strong>INR {{ number_format((float) $aircraft->crew_halt_charge, 2) }}</strong><br>
                            @endif
                            @if($aircraft->night_halt_charge)
                                Night Halt: <strong>INR {{ number_format((float) $aircraft->night_halt_charge, 2) }}</strong>
                            @endif
                        </div>
                        @if($aircraft->pricing_notes)
                            <div class="muted" style="font-size: 12px; margin-top: 4px;">{{ $aircraft->pricing_notes }}</div>
                        @endif
                    </div>
                </div>

                @if($aircraft->description)
                <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border-light);">
                    <span class="muted" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Description & Operational Profile</span>
                    <div style="margin-top: 6px; font-size: 13.5px; line-height: 1.6; color: var(--text-secondary);" class="preserve-lines">
                        {{ $aircraft->description }}
                    </div>
                </div>
                @endif
            </section>
        </div>

        <div>
            <!-- Quick Actions & Linked Services Card -->
            <section class="card">
                <h2>Suitable Aviation Services</h2>
                <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px;">
                    @forelse($aircraft->services as $service)
                        <span class="badge badge-info">{{ $service->name }}</span>
                    @empty
                        <p class="muted" style="font-size: 13px;">No specific services linked yet.</p>
                    @endforelse
                </div>

                @can('pricing.override')
                <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border-light);">
                    <a href="{{ route('admin.flights.setup') }}" class="button button-secondary" style="width: 100%;">
                        Configure Rates in Workflow Setup
                    </a>
                </div>
                @endcan
            </section>
        </div>
    </div>
</x-layouts.app>
