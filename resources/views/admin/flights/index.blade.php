<x-layouts.app title="Flight Quotations & Bookings | AeroBroker India">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted">Charter Operations · Automated Flight Pipeline</div>
            <h1>Flight Quotations & Bookings</h1>
        </div>
        <div class="topbar-actions">
            @can('pricing.override')
            <a class="button button-secondary" href="{{ route('admin.flights.setup') }}">
                <span>⚙️ Quotation Settings</span>
            </a>
            @endcan
            <a class="button" href="{{ route('flights.create') }}" target="_blank">
                <span>+ New Flight Quotation</span>
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <section class="card" style="padding: 20px;">
        <form method="GET" class="filters" style="margin-bottom: 0;">
            <div>
                <label for="status">Filter by Status</label>
                <select id="status" name="status">
                    <option value="">All statuses ({{ \App\Models\FlightQuotation::count() }})</option>
                    @foreach(\App\Enums\FlightStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                            {{ str_replace('_', ' ', $status->value) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button class="button" type="submit">Apply Filter</button>
            @if(request('status'))
                <a href="{{ route('admin.flights.index') }}" class="button button-secondary">Clear</a>
            @endif
        </form>
    </section>

    <section class="card" style="margin-top: 20px; padding: 0; overflow: hidden;">
        <div class="table-scroll" style="margin: 0; border: none; border-radius: 0;">
            <table>
                <thead>
                    <tr>
                        <th>Reference / Client</th>
                        <th>Route / Schedule</th>
                        <th>Helicopter & Service</th>
                        <th>Status</th>
                        <th>Payment & Booking</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($quotations as $quotation)
                    @php
                        $badgeClass = match($quotation->status->value) {
                            'BOOKING_CONFIRMED' => 'badge-success',
                            'PAYMENT_SUCCESSFUL', 'OPERATIONAL_CONFIRMATION_PENDING' => 'badge-info',
                            'OPERATOR_APPROVAL_PENDING', 'CUSTOMER_APPROVAL_PENDING' => 'badge-warning',
                            'BOOKING_CANCELLED', 'OPERATOR_REJECTED', 'CUSTOMER_REJECTED' => 'badge-danger',
                            default => 'badge-neutral',
                        };
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('admin.flights.show', $quotation) }}" style="font-weight: 700; color: var(--brand-primary); font-size: 14px;">
                                {{ $quotation->reference }}
                            </a>
                            <div style="font-weight: 500; margin-top: 2px;">{{ $quotation->customer_name }}</div>
                            <div class="muted" style="font-size: 12px;">{{ $quotation->mobile }}</div>
                        </td>
                        <td>
                            <div style="font-weight: 600;">
                                {{ $quotation->pickup['city'] ?? $quotation->pickup['formatted_address'] }}
                                <span style="color: var(--text-muted);">→</span>
                                {{ $quotation->dropoff['city'] ?? $quotation->dropoff['formatted_address'] }}
                            </div>
                            <div class="muted" style="font-size: 12px; margin-top: 3px;">
                                📅 {{ $quotation->departure_at->format('d M Y, H:i') }}
                                ({{ $quotation->trip_type === 'round-trip' ? 'Round Trip' : 'One Way' }})
                            </div>
                        </td>
                        <td>
                            <div style="font-weight: 500;">{{ $quotation->aircraft->type->name ?? 'Helicopter' }}</div>
                            <div class="muted" style="font-size: 12px;">
                                {{ $quotation->service->name ?? 'Charter' }} · {{ $quotation->passengers }} pax
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $badgeClass }}">
                                {{ str_replace('_', ' ', $quotation->status->value) }}
                            </span>
                        </td>
                        <td>
                            @if($quotation->payment)
                                <div style="font-weight: 600; font-size: 13px;">
                                    {{ $quotation->payment->currency }} {{ number_format((float) $quotation->payment->amount, 2) }}
                                </div>
                                <span class="badge {{ $quotation->payment->paid_at ? 'badge-success' : 'badge-warning' }}" style="font-size: 10px; margin-top: 2px;">
                                    {{ $quotation->payment->status }}
                                </span>
                            @else
                                <span class="muted" style="font-size: 12px;">No payment created</span>
                            @endif

                            @if($quotation->booking)
                                <div style="font-size: 11px; font-weight: 600; color: var(--brand-primary); margin-top: 4px;">
                                    Booking: {{ $quotation->booking->number }}
                                </div>
                            @endif
                        </td>
                        <td style="text-align: right;">
                            <a class="button button-secondary button-sm" href="{{ route('admin.flights.show', $quotation) }}">
                                View Details →
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <div class="empty-state-icon">🚁</div>
                                <h3>No flight quotations found</h3>
                                <p>No flight requests match your selected criteria. Try changing the filter or create a new quote.</p>
                                <a href="{{ route('flights.create') }}" class="button button-sm" target="_blank">+ Create Quotation</a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($quotations->hasPages())
        <div style="padding: 16px 20px; border-top: 1px solid var(--border-light); background: var(--bg-subtle);">
            {{ $quotations->links() }}
        </div>
        @endif
    </section>
</x-layouts.app>
