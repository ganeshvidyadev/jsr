<x-layouts.app title="Operations Command Center | JSR Aviation">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted">Operations Command Center · Real-time Charter Logistics</div>
            <h1>Welcome back, {{ auth()->user()->name }}</h1>
        </div>
        <div class="topbar-actions">
            <a class="button button-secondary button-sm" href="{{ route('charter-request.create') }}" target="_blank">
                <span>+ Custom Enquiry</span>
            </a>
            <a class="button button-sm" href="{{ route('flights.create') }}" target="_blank">
                <span>+ Instant Flight Estimate</span>
            </a>
        </div>
    </div>

    <!-- Primary Metric Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Charter Enquiries</div>
            <div class="stat-value">{{ $charterRequestsCount }}</div>
            <div class="stat-context">{{ $todayCharterRequests }} received today</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Active Quotations</div>
            <div class="stat-value">{{ $flightQuotationsCount }}</div>
            <div class="stat-context">Generated instant estimates</div>
        </div>

        <div class="stat-card" style="--brand-primary: #f59e0b;">
            <div class="stat-label">Awaiting Operator</div>
            <div class="stat-value" style="color: #b45309;">{{ $awaitingOperator }}</div>
            <div class="stat-context">Pending operator review / pricing</div>
        </div>

        <div class="stat-card" style="--brand-primary: #3b82f6;">
            <div class="stat-label">Quotes Sent to Customer</div>
            <div class="stat-value" style="color: #1d4ed8;">{{ $customerApprovalPending }}</div>
            <div class="stat-context">Awaiting customer acceptance</div>
        </div>

        <div class="stat-card" style="--brand-primary: #8b5cf6;">
            <div class="stat-label">Operational Confirmation</div>
            <div class="stat-value" style="color: #6d28d9;">{{ $operationalConfirmationPending }}</div>
            <div class="stat-context">Paid; awaiting final flight pack</div>
        </div>

        <div class="stat-card" style="--brand-primary: #10b981;">
            <div class="stat-label">Confirmed Flights</div>
            <div class="stat-value" style="color: #047857;">{{ $confirmedFlights }}</div>
            <div class="stat-context">Fully confirmed charters</div>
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

    <!-- Two-column tables of recent operations -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(480px, 1fr)); gap: 24px;">
        <!-- Recent Flight Quotations & Bookings -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <div>
                    <h2 style="margin: 0;">Flight Quotation Pipeline</h2>
                    <p class="muted" style="margin: 4px 0 0;">Recent online estimates & booking requests</p>
                </div>
                <a href="{{ route('admin.flights.index') }}" class="button button-secondary button-sm">View All ({{ $flightQuotationsCount }})</a>
            </div>

            @if($recentFlightQuotations->isEmpty())
                <div class="empty-state">
                    <div class="empty-state-icon">🚁</div>
                    <h3>No flight requests yet</h3>
                    <p>When clients or operations create air-distance estimates, they will appear in this pipeline.</p>
                    <a href="{{ route('flights.create') }}" class="button button-sm" target="_blank">Create Estimate</a>
                </div>
            @else
                <div class="table-scroll" style="margin-top: 0;">
                    <table>
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Client / Route</th>
                                <th>Status</th>
                                <th>Payable Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentFlightQuotations as $quotation)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.flights.show', $quotation) }}" style="font-weight: 600;">
                                        {{ $quotation->reference }}
                                    </a>
                                    <div class="muted" style="font-size: 11px;">{{ $quotation->created_at->format('d M, H:i') }}</div>
                                </td>
                                <td>
                                    <div style="font-weight: 500;">{{ $quotation->customer_name }}</div>
                                    <div class="muted" style="font-size: 12px;">
                                        {{ $quotation->pickup['city'] ?? 'Origin' }} → {{ $quotation->dropoff['city'] ?? 'Destination' }}
                                    </div>
                                </td>
                                <td>
                                    @php
                                        $badgeClass = match($quotation->status->value) {
                                            'BOOKING_CONFIRMED' => 'badge-success',
                                            'PAYMENT_SUCCESSFUL', 'OPERATIONAL_CONFIRMATION_PENDING' => 'badge-info',
                                            'OPERATOR_APPROVAL_PENDING', 'CUSTOMER_APPROVAL_PENDING' => 'badge-warning',
                                            'BOOKING_CANCELLED', 'OPERATOR_REJECTED', 'CUSTOMER_REJECTED' => 'badge-danger',
                                            default => 'badge-neutral',
                                        };
                                    @endphp
                                    <span class="badge {{ $badgeClass }}">
                                        {{ str_replace('_', ' ', $quotation->status->value) }}
                                    </span>
                                </td>
                                <td>
                                    <span style="font-weight: 600;">
                                        INR {{ number_format((float) ($quotation->approvedRevision->total ?? $quotation->revisions->first()?->total ?? 0), 2) }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Recent Charter Requests -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <div>
                    <h2 style="margin: 0;">Charter Enquiries (Bespoke)</h2>
                    <p class="muted" style="margin: 4px 0 0;">Custom multi-leg, wedding, and corporate requests</p>
                </div>
                <a href="{{ route('admin.charter-requests.index') }}" class="button button-secondary button-sm">View All ({{ $charterRequestsCount }})</a>
            </div>

            @if($recentCharterRequests->isEmpty())
                <div class="empty-state">
                    <div class="empty-state-icon">📋</div>
                    <h3>No charter enquiries yet</h3>
                    <p>Inbound customer requests submitted via the website enquiry form will be listed here.</p>
                </div>
            @else
                <div class="table-scroll" style="margin-top: 0;">
                    <table>
                        <thead>
                            <tr>
                                <th>Request ID</th>
                                <th>Customer / Route</th>
                                <th>Trip Type</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentCharterRequests as $charter)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.charter-requests.show', $charter) }}" style="font-weight: 600;">
                                        {{ $charter->request_number }}
                                    </a>
                                    <div class="muted" style="font-size: 11px;">{{ $charter->submitted_at->format('d M, H:i') }}</div>
                                </td>
                                <td>
                                    <div style="font-weight: 500;">{{ $charter->customer->first_name }} {{ $charter->customer->last_name }}</div>
                                    <div class="muted" style="font-size: 12px;">
                                        {{ $charter->segments->first()?->origin_text }} → {{ $charter->segments->first()?->destination_text }}
                                    </div>
                                </td>
                                <td>
                                    <span style="font-size: 12px; color: var(--text-secondary); text-transform: capitalize;">
                                        {{ str($charter->trip_type->value ?? $charter->trip_type)->replace('-', ' ') }}
                                    </span>
                                    <div class="muted" style="font-size: 11px;">{{ $charter->total_passengers }} pax</div>
                                </td>
                                <td>
                                    @php
                                        $charterBadge = match($charter->status->value ?? $charter->status) {
                                            'confirmed', 'completed' => 'badge-success',
                                            'reviewing', 'operator-search', 'quote-received' => 'badge-info',
                                            'customer-quote-sent', 'payment-pending' => 'badge-warning',
                                            'cancelled', 'lost' => 'badge-danger',
                                            default => 'badge-neutral',
                                        };
                                    @endphp
                                    <span class="badge {{ $charterBadge }}">
                                        {{ str($charter->status->value ?? $charter->status)->replace('-', ' ')->title() }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Quick Operations Navigation Card -->
    <div class="card" style="margin-top: 24px;">
        <h2>Quick Operational Tasks</h2>
        <div style="display: flex; flex-wrap: wrap; gap: 12px;">
            <a href="{{ route('admin.flights.index') }}" class="button button-secondary">Review Pending Flight Quotes</a>
            <a href="{{ route('admin.operators.index') }}" class="button button-secondary">Verify Helicopter Operators</a>
            <a href="{{ route('admin.aircraft.index') }}" class="button button-secondary">Configure Aircraft Fleet</a>
            <a href="{{ route('admin.locations.index') }}" class="button button-secondary">Verify Helipad Approvals</a>
            @can('pricing.override')
            <a href="{{ route('admin.flights.setup') }}" class="button button-subtle">Manage Margin & Tax Rules</a>
            @endcan
        </div>
    </div>
</x-layouts.app>
