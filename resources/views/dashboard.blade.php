<x-layouts.app title="Operations Command Center | JSR Aviation">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted">Operations Command Center · Real-time Charter Logistics</div>
            <h1>Welcome back, {{ auth()->user()->name }}</h1>
        </div>
        <div class="topbar-actions">
            <a class="button button-sm" href="{{ route('flights.create') }}" target="_blank">
                <span>+ New Quotation</span>
            </a>
        </div>
    </div>

    <!-- Primary Metric Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">All Bookings</div>
            <div class="stat-value">{{ $bookingsCount }}</div>
            <div class="stat-context">{{ $todayBookings }} received today</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Package Bookings</div>
            <div class="stat-value">{{ $packageBookingsCount }}</div>
            <div class="stat-context">Char Dham, wedding & event packages</div>
        </div>

        <div class="stat-card" style="--brand-primary: #f59e0b;">
            <div class="stat-label">Awaiting Operator</div>
            <div class="stat-value" style="color: #b45309;">{{ $awaitingOperator }}</div>
            <div class="stat-context">Pending operator review / pricing</div>
        </div>

        <div class="stat-card" style="--brand-primary: #3b82f6;">
            <div class="stat-label">Awaiting Customer</div>
            <div class="stat-value" style="color: #1d4ed8;">{{ $customerApprovalPending }}</div>
            <div class="stat-context">Quote acceptance or payment</div>
        </div>

        <div class="stat-card" style="--brand-primary: #8b5cf6;">
            <div class="stat-label">Operational Confirmation</div>
            <div class="stat-value" style="color: #6d28d9;">{{ $operationalConfirmationPending }}</div>
            <div class="stat-context">Paid; awaiting final flight pack</div>
        </div>

        <div class="stat-card" style="--brand-primary: #10b981;">
            <div class="stat-label">Confirmed Flights</div>
            <div class="stat-value" style="color: #047857;">{{ $confirmedFlights }}</div>
            <div class="stat-context">Confirmed or dispatched flights</div>
        </div>
    </div>

    <!-- Secondary Context Stats Bar -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 28px;">
        <div style="background: #ffffff; border: 1px solid var(--border-light); border-radius: 10px; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between;">
            <div>
                <span class="muted" style="font-size: 12px; font-weight: 600;">OPERATORS</span>
                <div style="font-size: 18px; font-weight: 700;">{{ $verifiedOperatorsCount }} / {{ $operatorsCount }}</div>
            </div>
            <span class="badge badge-success">{{ $verifiedOperatorsCount }} Verified</span>
        </div>

        <div style="background: #ffffff; border: 1px solid var(--border-light); border-radius: 10px; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between;">
            <div>
                <span class="muted" style="font-size: 12px; font-weight: 600;">ACTIVE FLEET</span>
                <div style="font-size: 18px; font-weight: 700;">{{ $aircraftCount }} Aircraft</div>
            </div>
            <a href="{{ route('admin.aircraft.index') }}" class="button button-secondary button-sm">View Fleet</a>
        </div>

        <div style="background: #ffffff; border: 1px solid var(--border-light); border-radius: 10px; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between;">
            <div>
                <span class="muted" style="font-size: 12px; font-weight: 600;">REGISTERED CLIENTS</span>
                <div style="font-size: 18px; font-weight: 700;">{{ $customersCount }}</div>
            </div>
            <a href="{{ route('admin.customers.index') }}" class="button button-secondary button-sm">CRM</a>
        </div>
    </div>

    <!-- Recent bookings (all types) -->
    <div class="card card-flush">
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 20px 24px 12px;">
            <div>
                <h2 style="margin: 0;">Recent Bookings</h2>
                <p class="muted" style="margin: 4px 0 0;">Charter quotations and package bookings</p>
            </div>
            <a href="{{ route('admin.flights.index') }}" class="button button-secondary button-sm">View All ({{ $bookingsCount }})</a>
        </div>

        @if($recentBookings->isEmpty())
            <div class="empty-state">
                <div class="empty-state-icon">🚁</div>
                <h3>No bookings yet</h3>
                <p>Quotations and package bookings will appear here as soon as customers submit them.</p>
                <a href="{{ route('flights.create') }}" class="button button-sm" target="_blank">Create Quotation</a>
            </div>
        @else
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Type</th>
                            <th>Client / Route</th>
                            <th>Status</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentBookings as $booking)
                        @php
                            $badgeClass = match($booking->status) {
                                \App\Enums\FlightStatus::BookingConfirmed, \App\Enums\FlightStatus::FlightDispatched => 'badge-success',
                                \App\Enums\FlightStatus::PaymentSuccessful, \App\Enums\FlightStatus::OperationalConfirmationPending, \App\Enums\FlightStatus::PaymentPending => 'badge-info',
                                \App\Enums\FlightStatus::OperatorApprovalPending, \App\Enums\FlightStatus::CustomerApprovalPending => 'badge-warning',
                                \App\Enums\FlightStatus::BookingCancelled, \App\Enums\FlightStatus::OperatorRejected, \App\Enums\FlightStatus::CustomerRejected => 'badge-danger',
                                default => 'badge-neutral',
                            };
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ $booking->isPackage() ? route('admin.package-bookings.show', $booking) : route('admin.flights.show', $booking) }}" style="font-weight: 600;">{{ $booking->reference }}</a>
                                <div class="muted" style="font-size: 11px;">{{ $booking->created_at->format('d M, H:i') }} IST</div>
                            </td>
                            <td><span class="badge {{ $booking->isPackage() ? 'badge-primary' : 'badge-info' }}">{{ $booking->isPackage() ? 'Package' : 'Quotation' }}</span></td>
                            <td>
                                <div style="font-weight: 500;">{{ $booking->customer_name }}</div>
                                <div class="muted" style="font-size: 12px;">{{ $booking->routeLabel() }}</div>
                            </td>
                            <td><span class="badge {{ $badgeClass }}">{{ $booking->status->label() }}</span></td>
                            <td><span style="font-weight: 600;">{{ $booking->currency }} {{ number_format((float) ($booking->payment?->amount ?? $booking->total_amount ?? 0), 2) }}</span></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.app>
