<x-layouts.app title="Bookings | JSR Aviation">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted">Charter Operations · All bookings</div>
            <h1>Bookings</h1>
        </div>
        <div class="topbar-actions">
            @can('pricing.override')
            <a class="button button-secondary" href="{{ route('admin.flights.setup') }}">
                <span>⚙️ Quotation Settings</span>
            </a>
            @endcan
            <a class="button" href="{{ route('flights.create') }}" target="_blank">
                <span>+ New Quotation</span>
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <section class="card card-flush">
        <form method="GET" class="filters filters-inline">
            <div>
                <label for="search">Search</label>
                <input id="search" name="search" type="search" value="{{ request('search') }}" placeholder="Reference, name, email, mobile">
            </div>
            @if($canManageQuotations)
            <div>
                <label for="type">Booking type</label>
                <select id="type" name="type">
                    <option value="">All types</option>
                    @foreach(\App\Enums\BookingType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach(\App\Enums\FlightStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display: flex; gap: 8px; align-items: flex-end;">
                <button class="button" type="submit">Apply</button>
                @if(request()->hasAny(['search', 'type', 'status']))
                    <a href="{{ route('admin.flights.index') }}" class="button button-secondary">Clear</a>
                @endif
            </div>
        </form>
    </section>

    <section class="card card-flush" style="margin-top: 20px;">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Reference / Client</th>
                        <th>Type</th>
                        <th style="min-width: 240px;">Route / Schedule</th>
                        <th>Helicopter</th>
                        <th>Status</th>
                        <th>Amount & Payment</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                    @php
                        $badgeClass = match($booking->status) {
                            \App\Enums\FlightStatus::BookingConfirmed, \App\Enums\FlightStatus::FlightDispatched => 'badge-success',
                            \App\Enums\FlightStatus::PaymentSuccessful, \App\Enums\FlightStatus::OperationalConfirmationPending, \App\Enums\FlightStatus::PaymentPending => 'badge-info',
                            \App\Enums\FlightStatus::OperatorApprovalPending, \App\Enums\FlightStatus::CustomerApprovalPending => 'badge-warning',
                            \App\Enums\FlightStatus::BookingCancelled, \App\Enums\FlightStatus::OperatorRejected, \App\Enums\FlightStatus::CustomerRejected => 'badge-danger',
                            default => 'badge-neutral',
                        };
                        $detailUrl = $booking->isPackage() ? route('admin.package-bookings.show', $booking) : route('admin.flights.show', $booking);
                        $amount = $booking->payment?->amount ?? $booking->total_amount;
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ $detailUrl }}" style="font-weight: 700; color: var(--brand-primary); font-size: 14px;">
                                {{ $booking->reference }}
                            </a>
                            <div style="font-weight: 500; margin-top: 2px;">{{ $booking->customer_name }}</div>
                            <div class="muted" style="font-size: 12px;">{{ $booking->mobile }}</div>
                        </td>
                        <td>
                            <span class="badge {{ $booking->isPackage() ? 'badge-primary' : 'badge-info' }}">{{ $booking->isPackage() ? 'Package' : 'Quotation' }}</span>
                            @if($booking->isPackage() && $booking->package)
                                <div class="muted" style="font-size: 11.5px; margin-top: 4px;">{{ str($booking->package->name)->limit(28) }}</div>
                            @endif
                        </td>
                        <td>
                            <div style="font-weight: 600; max-width: 280px;">{{ $booking->routeLabel() }}</div>
                            <div class="muted" style="font-size: 12px; margin-top: 3px;">
                                📅 {{ $booking->departure_at->format('d M Y, H:i') }} IST
                                · {{ $booking->trip_type === 'round-trip' ? 'Round trip' : (count($booking->stopList()) > 2 ? 'Multi-stop' : 'One way') }}
                            </div>
                        </td>
                        <td>
                            <div style="font-weight: 500;">{{ $booking->aircraftType->name ?? $booking->aircraft?->type?->name ?? 'Helicopter' }}</div>
                            <div class="muted" style="font-size: 12px;">
                                {{ $booking->service->name ?? ($booking->isPackage() ? 'Package flight' : 'Charter') }} · {{ $booking->passengers }} pax
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $badgeClass }}">{{ $booking->status->label() }}</span>
                        </td>
                        <td>
                            @if($amount)
                                <div style="font-weight: 600; font-size: 13px;">{{ $booking->currency }} {{ number_format((float) $amount, 2) }}</div>
                            @endif
                            <span class="badge {{ $booking->isPaid() || $booking->payment?->paid_at ? 'badge-success' : 'badge-warning' }}" style="font-size: 10px; margin-top: 2px;">
                                {{ $booking->isPaid() || $booking->payment?->paid_at ? 'Paid' : 'Unpaid' }}
                            </span>
                            @if($booking->booking_number && $booking->booking_number !== $booking->reference)
                                <div style="font-size: 11px; font-weight: 600; color: var(--brand-primary); margin-top: 4px;">Booking: {{ $booking->booking_number }}</div>
                            @endif
                        </td>
                        <td style="text-align: right;">
                            <a class="button button-secondary button-sm" href="{{ $detailUrl }}">View →</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <div class="empty-state-icon">🚁</div>
                                <h3>No bookings found</h3>
                                <p>No bookings match your filters. Try changing the filters or create a new quotation.</p>
                                <a href="{{ route('flights.create') }}" class="button button-sm" target="_blank">+ Create Quotation</a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($bookings->hasPages())
        <div class="card-footer">
            {{ $bookings->links() }}
        </div>
        @endif
    </section>
</x-layouts.app>
