<x-layouts.app title="Package Booking Details | JSR Aviation">
    <div style="margin-bottom: 24px;">
        <a href="{{ route('admin.package-bookings.index') }}" class="muted" style="font-size: 13px;">&larr; Back to Package Bookings</a>
        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: 8px;">
            <div>
                <h1 style="font-size: 24px; font-weight: 800; color: var(--text-primary); margin: 0 0 4px;">
                    Booking {{ $booking->booking_number }}
                </h1>
                <p class="muted" style="margin: 0; font-size: 13.5px;">
                    Requested on {{ $booking->created_at?->format('d M Y, h:i A') }} · {{ $booking->package->name ?? 'Helicopter Package' }}
                </p>
            </div>

            <div>
                @if($booking->isPaid())
                    <span class="badge badge-success" style="font-size: 13px; padding: 6px 14px;">✓ Payment Received</span>
                @else
                    <span class="badge badge-warning" style="font-size: 13px; padding: 6px 14px;">Pending Payment</span>
                @endif
            </div>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success">
            {{ session('status') }}
        </div>
    @endif

    <div style="display: grid; grid-template-columns: 1.15fr 0.85fr; gap: 24px;">
        <!-- Left: Booking Specifications -->
        <div>
            <div class="card" style="margin-bottom: 24px;">
                <h2 style="font-size: 16px; font-weight: 700; color: var(--text-primary); margin: 0 0 16px;">
                    Flight Mission & Customer Details
                </h2>

                <div class="detail-grid">
                    <div>
                        <div class="muted" style="font-size: 12px; text-transform: uppercase; font-weight: 600;">Customer Name</div>
                        <div style="font-size: 14.5px; font-weight: 600; color: var(--text-primary); margin-top: 2px;">{{ $booking->customer_name }}</div>
                    </div>
                    <div>
                        <div class="muted" style="font-size: 12px; text-transform: uppercase; font-weight: 600;">Email & Phone</div>
                        <div style="font-size: 14px; margin-top: 2px;">
                            {{ $booking->customer_phone }}<br>
                            <span class="muted" style="font-size: 12px;">{{ $booking->customer_email }}</span>
                        </div>
                    </div>
                    <div>
                        <div class="muted" style="font-size: 12px; text-transform: uppercase; font-weight: 600;">Origin Helipad</div>
                        <div style="font-size: 14px; font-weight: 600; margin-top: 2px;">{{ $booking->origin_helipad }}</div>
                    </div>
                    <div>
                        <div class="muted" style="font-size: 12px; text-transform: uppercase; font-weight: 600;">Destination / Venue</div>
                        <div style="font-size: 14px; margin-top: 2px;">{{ $booking->destination_venue ?? 'As per package itinerary' }}</div>
                    </div>
                    <div>
                        <div class="muted" style="font-size: 12px; text-transform: uppercase; font-weight: 600;">Departure Date & Time</div>
                        <div style="font-size: 14px; font-weight: 600; margin-top: 2px;">
                            {{ $booking->departure_date?->format('d M Y') }} at {{ $booking->departure_time ?? '10:00 AM' }}
                        </div>
                    </div>
                    <div>
                        <div class="muted" style="font-size: 12px; text-transform: uppercase; font-weight: 600;">Passenger Count</div>
                        <div style="font-size: 14px; font-weight: 600; margin-top: 2px;">{{ $booking->passengers }} Passengers</div>
                    </div>
                    <div>
                        <div class="muted" style="font-size: 12px; text-transform: uppercase; font-weight: 600;">Assigned Aircraft</div>
                        <div style="font-size: 14px; margin-top: 2px;">
                            {{ $booking->aircraft ? $booking->aircraft->model . ' (' . $booking->aircraft->tail_number . ')' : 'Standard Fleet Matching' }}
                        </div>
                    </div>
                    <div>
                        <div class="muted" style="font-size: 12px; text-transform: uppercase; font-weight: 600;">Operator / Vendor</div>
                        <div style="font-size: 14px; margin-top: 2px;">
                            {{ $booking->operator?->company_name ?? 'Designated NSOP Carrier' }}
                        </div>
                    </div>
                </div>

                @if($booking->special_notes)
                    <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--border-light);">
                        <div class="muted" style="font-size: 12px; text-transform: uppercase; font-weight: 600;">Client Instructions</div>
                        <div style="font-size: 13.5px; color: var(--text-secondary); margin-top: 4px;">{{ $booking->special_notes }}</div>
                    </div>
                @endif
            </div>

            <!-- Super Admin Confidential Profit Analysis Box -->
            @if($isSuperAdmin)
                <div class="card" style="border: 2px solid #bfdbfe; background: #eff6ff; margin-bottom: 24px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                        <h2 style="font-size: 14px; font-weight: 800; color: #1e40af; text-transform: uppercase; letter-spacing: 0.05em; margin: 0;">
                            🔒 Super Admin Confidential: Margin & Profit Breakdown
                        </h2>
                        <span class="badge badge-info">Admin Eyes Only</span>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 12px;">
                        <div style="background: #ffffff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 14px; text-align: center;">
                            <div class="muted" style="font-size: 11px; text-transform: uppercase; font-weight: 600;">Vendor Base Cost</div>
                            <div style="font-size: 18px; font-weight: 800; color: var(--text-primary); margin-top: 4px;">
                                ₹{{ number_format((float) $booking->base_amount, 2) }}
                            </div>
                        </div>

                        <div style="background: #ffffff; border: 1px solid #bbf7d0; border-radius: 8px; padding: 14px; text-align: center;">
                            <div style="font-size: 11px; text-transform: uppercase; font-weight: 600; color: #166534;">Broker Gross Margin</div>
                            <div style="font-size: 18px; font-weight: 800; color: #15803d; margin-top: 4px;">
                                +₹{{ number_format((float) $booking->margin_amount, 2) }}
                            </div>
                        </div>

                        <div style="background: #ffffff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 14px; text-align: center;">
                            <div class="muted" style="font-size: 11px; text-transform: uppercase; font-weight: 600;">Customer Invoiced</div>
                            <div style="font-size: 18px; font-weight: 800; color: #1e40af; margin-top: 4px;">
                                ₹{{ number_format((float) $booking->total_amount, 2) }}
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Right: Operator Approval & Lifecycle Actions -->
        <div>
            <div class="card" style="border: 2px solid var(--border-light);">
                <h2 style="font-size: 16px; font-weight: 700; color: var(--text-primary); margin: 0 0 14px;">
                    Flight Slot Clearance & Operations
                </h2>

                <div style="margin-bottom: 20px;">
                    <div class="muted" style="font-size: 12px; text-transform: uppercase; font-weight: 600;">Current Workflow State</div>
                    <div style="margin-top: 6px;">
                        @if($booking->status === 'confirmed' || $booking->status === 'flight_dispatched')
                            <span class="badge badge-success" style="font-size: 13px;">✓ Confirmed & Dispatched</span>
                        @elseif($booking->status === 'approved_awaiting_payment')
                            <span class="badge badge-info" style="font-size: 13px;">Approved · Awaiting Customer Payment</span>
                        @elseif($booking->status === 'rejected')
                            <span class="badge badge-danger" style="font-size: 13px;">Declined</span>
                        @else
                            <span class="badge badge-warning" style="font-size: 13px;">⌛ Pending Operator Review</span>
                        @endif
                    </div>
                </div>

                @if($booking->vendor_notes)
                    <div style="background: var(--bg-subtle); border: 1px solid var(--border-light); border-radius: 8px; padding: 12px; margin-bottom: 20px; font-size: 13px;">
                        <strong>Dispatch Notes:</strong> {{ $booking->vendor_notes }}
                    </div>
                @endif

                @if($booking->status === 'pending_vendor_approval')
                    <form method="POST" action="{{ route('admin.package-bookings.approve', $booking) }}" style="margin-bottom: 12px;">
                        @csrf
                        <div style="margin-bottom: 12px;">
                            <label class="form-label" for="vendor_notes">Approval Notes / Slot Clearance Code</label>
                            <input type="text" name="vendor_notes" id="vendor_notes" class="form-control" value="Slot availability verified. Ready for passenger manifest." placeholder="Slot clearance notes">
                        </div>
                        <button type="submit" class="button button-primary" style="width: 100%; justify-content: center;">
                            ✓ Approve Slot & Send Payment Link to Customer
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.package-bookings.reject', $booking) }}" onsubmit="return confirm('Are you sure you want to decline this booking request?');">
                        @csrf
                        <button type="submit" class="button button-secondary" style="width: 100%; justify-content: center; color: #dc2626; border-color: #fca5a5;">
                            Decline Booking Request
                        </button>
                    </form>
                @elseif($booking->status === 'approved_awaiting_payment')
                    <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 14px; font-size: 13px; color: #1e40af; line-height: 1.5; margin-bottom: 16px;">
                        <strong>Awaiting Customer Payment:</strong> An email notification containing the secure payment link has been dispatched to {{ $booking->customer_email }}.
                    </div>

                    <a href="{{ route('packages.confirmation', $booking) }}" target="_blank" class="button button-secondary" style="width: 100%; justify-content: center;">
                        Open Customer Payment Screen ↗
                    </a>
                @elseif($booking->status === 'confirmed' || $booking->isPaid())
                    <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 14px; font-size: 13px; color: #065f46; line-height: 1.5; margin-bottom: 16px;">
                        <strong>Payment Cleared:</strong> ₹{{ number_format((float) $booking->total_amount, 2) }} processed. Transaction ref: {{ $booking->payment_id ?? 'JSR-TXN' }}.
                    </div>

                    <form method="POST" action="{{ route('admin.package-bookings.confirm', $booking) }}" style="margin-bottom: 12px;">
                        @csrf
                        <button type="submit" class="button button-primary" style="width: 100%; justify-content: center;">
                            Confirm Aircraft Dispatch & Pilot Rostering
                        </button>
                    </form>

                    <a href="{{ route('customer.orders.package-invoice', $booking) }}" class="button button-secondary" style="width: 100%; justify-content: center;">
                        📄 Download Official Tax Invoice (PDF)
                    </a>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
