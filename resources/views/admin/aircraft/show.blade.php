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
                        <span class="muted" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Max Capacity &amp; Baggage</span>
                        <div style="font-size: 14px; font-weight: 600; margin-top: 4px;">
                            Max Capacity: {{ $aircraft->passenger_capacity }} Passengers · {{ $aircraft->crew_capacity }} Crew
                        </div>
                        <div class="muted" style="font-size: 12px; margin-top: 2px;">
                            @if($aircraft->maximum_passenger_weight_kg)
                                Max Passenger Weight: {{ rtrim(rtrim((string) $aircraft->maximum_passenger_weight_kg, '0'), '.') }} kg<br>
                            @endif
                            @if($aircraft->resolvedMinBaggageAllowanceKg() !== null)
                                Min Baggage Allowance: {{ rtrim(rtrim((string) $aircraft->resolvedMinBaggageAllowanceKg(), '0'), '.') }} kg / pax<br>
                            @endif
                            @if($aircraft->maximum_baggage_kg)
                                Max Total Baggage: {{ rtrim(rtrim((string) $aircraft->maximum_baggage_kg, '0'), '.') }} kg<br>
                            @endif
                            Baggage Note: {{ $aircraft->baggage_capacity ?: 'Standard soft luggage' }}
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

            <!-- Booking Terms & Cancellation Policy Card -->
            @php
                $bookingTerms = $aircraft->resolvedBookingTerms();
                $cancellationSlabs = $aircraft->resolvedCancellationSlabs();
                $cancellationPolicy = $aircraft->resolvedCancellationPolicy();
            @endphp
            <section class="card" style="margin-top: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 14px;">
                    <div>
                        <h2 style="margin: 0;">Booking Terms &amp; Cancellation Policy</h2>
                        <p class="muted" style="margin: 4px 0 0; font-size: 13px;">Shown to customers during quotation and booking for this aircraft.</p>
                    </div>
                    <a href="{{ route('admin.aircraft.edit', $aircraft) }}" class="button button-secondary button-sm">Edit Terms &amp; Policy</a>
                </div>

                @if($bookingTerms !== [])
                    <div style="margin-bottom: 16px;">
                        <span class="muted" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Booking Terms</span>
                        <ul style="margin: 8px 0 0; padding-left: 20px; color: var(--text-secondary); font-size: 13.5px; line-height: 1.6;">
                            @foreach($bookingTerms as $term)
                                <li>{{ $term }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($cancellationSlabs !== [])
                    <div style="margin-bottom: 14px;">
                        <span class="muted" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Cancellation Policy</span>
                        <div class="table-scroll" style="margin-top: 8px;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Notice Window Before Departure</th>
                                        <th style="text-align: right;">Cancellation Fee</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($cancellationSlabs as $slab)
                                        <tr>
                                            <td style="font-weight: 500;">{{ $slab['window'] ?? '-' }}</td>
                                            <td style="text-align: right; font-weight: 700;">{{ rtrim(rtrim(number_format((float) ($slab['penalty_percent'] ?? 0), 2), '0'), '.') }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @if($cancellationPolicy)
                    <div class="preserve-lines" style="font-size: 13px; color: var(--text-secondary); background: var(--bg-muted); padding: 10px 14px; border-radius: 6px;">{{ $cancellationPolicy }}</div>
                @endif

                @if($bookingTerms === [] && $cancellationSlabs === [] && ! $cancellationPolicy)
                    <p class="muted" style="font-size: 13px; margin: 0;">No booking terms or cancellation policy configured yet.</p>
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
