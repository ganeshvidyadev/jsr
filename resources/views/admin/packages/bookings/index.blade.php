<x-layouts.app title="Package Bookings | JSR Aviation">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px;">
        <div>
            <h1 style="font-size: 24px; font-weight: 800; color: var(--text-primary); margin: 0 0 6px;">
                Helicopter Package Bookings
            </h1>
            <p class="muted" style="margin: 0; font-size: 13.5px;">
                Review incoming package charter orders, approve flight slots, and track payment clearances.
            </p>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success">
            {{ session('status') }}
        </div>
    @endif

    <div class="card" style="padding: 0; overflow: hidden;">
        <table class="table">
            <thead>
                <tr>
                    <th>Booking #</th>
                    <th>Package & Customer</th>
                    <th>Route / Helipad</th>
                    <th>Flight Date</th>
                    <th>Customer Total</th>
                    @if($isSuperAdmin)
                        <th>Operator Payout</th>
                        <th>Broker Profit</th>
                    @endif
                    <th>Payment</th>
                    <th>Booking Status</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bookings as $b)
                    <tr>
                        <td>
                            <strong style="color: var(--brand-primary); font-size: 13.5px;">{{ $b->booking_number }}</strong>
                            <div class="muted" style="font-size: 11px;">{{ $b->created_at?->format('d M Y, h:i A') }}</div>
                        </td>
                        <td>
                            <div style="font-weight: 600; color: var(--text-primary);">{{ $b->package->name ?? 'Helicopter Package' }}</div>
                            <div class="muted" style="font-size: 12px;">{{ $b->customer_name }} · {{ $b->customer_phone }}</div>
                        </td>
                        <td>
                            <div>{{ $b->origin_helipad }}</div>
                            <div class="muted" style="font-size: 11.5px;">&rarr; {{ str($b->destination_venue)->limit(25) }}</div>
                        </td>
                        <td>
                            {{ $b->departure_date?->format('d M Y') }}
                            <div class="muted" style="font-size: 11.5px;">{{ $b->departure_time ?? '10:00 AM' }} · {{ $b->passengers }} Pax</div>
                        </td>
                        <td>
                            <strong style="font-size: 14px; color: #166534;">₹{{ number_format((float) $b->total_amount, 2) }}</strong>
                        </td>
                        @if($isSuperAdmin)
                            <td>
                                ₹{{ number_format((float) $b->base_amount, 2) }}
                            </td>
                            <td>
                                <span class="badge badge-success">+₹{{ number_format((float) $b->margin_amount, 2) }}</span>
                            </td>
                        @endif
                        <td>
                            @if($b->isPaid())
                                <span class="badge badge-success">Paid</span>
                            @else
                                <span class="badge badge-warning">Unpaid</span>
                            @endif
                        </td>
                        <td>
                            @if($b->status === 'confirmed' || $b->status === 'flight_dispatched')
                                <span class="badge badge-success">{{ str($b->status)->replace('_', ' ')->title() }}</span>
                            @elseif($b->status === 'approved_awaiting_payment')
                                <span class="badge badge-info">Approved · Awaiting Pay</span>
                            @elseif($b->status === 'rejected')
                                <span class="badge badge-danger">Declined</span>
                            @else
                                <span class="badge badge-warning">Pending Approval</span>
                            @endif
                        </td>
                        <td style="text-align: right;">
                            <a href="{{ route('admin.package-bookings.show', $b) }}" class="button button-secondary" style="padding: 5px 12px; font-size: 12px;">
                                Review &rarr;
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $isSuperAdmin ? 10 : 8 }}" style="text-align: center; padding: 48px;" class="muted">
                            No helicopter package bookings recorded yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($bookings->hasPages())
        <div style="margin-top: 18px;">
            {{ $bookings->links() }}
        </div>
    @endif
</x-layouts.app>
