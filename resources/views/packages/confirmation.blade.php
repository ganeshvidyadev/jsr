<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <title>Booking Status - {{ $booking->booking_number }} | JSR Aviation</title>
    <style>
        :root {
            --navy: #0b2e4f;
            --blue: #1e40af;
            --ink: #0f172a;
            --text-secondary: #334155;
            --muted: #64748b;
            --light: #f8fafc;
            --white: #ffffff;
            --line: #e2e8f0;
            --radius-md: 12px;
            --radius-lg: 20px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: var(--ink);
            background: #f8fafc;
            line-height: 1.6;
            padding: 40px 16px;
        }
        a { color: inherit; text-decoration: none; }
        .card {
            max-width: 680px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: var(--radius-lg);
            padding: 40px;
            box-shadow: 0 10px 25px -5px rgb(15 23 42 / 0.08);
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--line);
            padding-bottom: 24px;
            margin-bottom: 28px;
        }
        .logo { font-size: 20px; font-weight: 800; color: var(--navy); }
        .badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .badge-pending { background: #fffbeb; color: #b45309; border: 1px solid #fef3c7; }
        .badge-approved { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
        .badge-confirmed { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .table { width: 100%; border-collapse: collapse; margin: 24px 0; font-size: 14px; }
        .table td { padding: 12px; border-bottom: 1px solid #f1f5f9; }
        .table td:first-child { color: var(--muted); font-weight: 500; width: 40%; }
        .table td:last-child { font-weight: 600; color: var(--navy); }
        .price-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            margin: 24px 0;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-radius: 10px;
            padding: 12px 24px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .btn-pay { background: #16a34a; color: #ffffff; border: none; width: 100%; font-size: 16px; padding: 14px; }
        .btn-pay:hover { background: #15803d; }
        .btn-invoice { background: var(--navy); color: #ffffff; border: none; }
        .btn-invoice:hover { background: var(--blue); }
        .btn-outline { background: #ffffff; border: 1px solid var(--line); color: var(--navy); }
        @media (max-width: 680px) {
            body { padding: 16px 12px; }
            .card { padding: 20px; border-radius: 14px; }
            .header { flex-wrap: wrap; gap: 10px; padding-bottom: 16px; margin-bottom: 20px; }
            .lifecycle-steps { grid-template-columns: repeat(2, 1fr) !important; gap: 12px !important; }
            .table td { padding: 10px 6px; font-size: 13px; }
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <div class="logo">JSR AVIATION</div>
            @if($booking->isPaid())
                <span class="badge badge-confirmed">✓ Payment Confirmed & Slot Locked</span>
            @elseif($booking->status === \App\Enums\FlightStatus::PaymentPending)
                <span class="badge badge-approved">✓ Operator Approved · Ready for Payment</span>
            @else
                <span class="badge badge-pending">⌛ Awaiting Vendor Approval</span>
            @endif
        </div>

        @if(session('status'))
            <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 14px 18px; border-radius: 8px; font-size: 13.5px; margin-bottom: 24px;">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 14px 18px; border-radius: 8px; font-size: 13.5px; margin-bottom: 24px;">
                {{ $errors->first() }}
            </div>
        @endif

        <h1 style="font-size: 24px; font-weight: 800; color: var(--navy); margin: 0 0 8px;">
            Booking Status: {{ $booking->booking_number }}
        </h1>
        <p style="color: var(--text-secondary); font-size: 14.5px; margin: 0;">
            Package: <strong>{{ $booking->package->name ?? 'Helicopter Package' }}</strong>
        </p>

        <!-- Lifecycle Progress Bar -->
        <div class="lifecycle-steps" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 28px 0 20px; text-align: center;">
            <div style="border-top: 4px solid var(--blue); padding-top: 8px;">
                <div style="font-size: 11px; font-weight: 700; color: var(--blue);">STEP 1</div>
                <div style="font-size: 12px; font-weight: 600;">Request Sent</div>
            </div>
            <div style="border-top: 4px solid {{ in_array($booking->status, [\App\Enums\FlightStatus::PaymentPending, \App\Enums\FlightStatus::BookingConfirmed, \App\Enums\FlightStatus::FlightDispatched], true) || $booking->isPaid() ? 'var(--blue)' : '#cbd5e1' }}; padding-top: 8px;">
                <div style="font-size: 11px; font-weight: 700; color: {{ in_array($booking->status, [\App\Enums\FlightStatus::PaymentPending, \App\Enums\FlightStatus::BookingConfirmed, \App\Enums\FlightStatus::FlightDispatched], true) || $booking->isPaid() ? 'var(--blue)' : 'var(--muted)' }};">STEP 2</div>
                <div style="font-size: 12px; font-weight: 600;">Vendor Approval</div>
            </div>
            <div style="border-top: 4px solid {{ $booking->isPaid() ? '#16a34a' : '#cbd5e1' }}; padding-top: 8px;">
                <div style="font-size: 11px; font-weight: 700; color: {{ $booking->isPaid() ? '#16a34a' : 'var(--muted)' }};">STEP 3</div>
                <div style="font-size: 12px; font-weight: 600;">Payment Done</div>
            </div>
            <div style="border-top: 4px solid {{ $booking->isPaid() ? '#16a34a' : '#cbd5e1' }}; padding-top: 8px;">
                <div style="font-size: 11px; font-weight: 700; color: {{ $booking->isPaid() ? '#16a34a' : 'var(--muted)' }};">STEP 4</div>
                <div style="font-size: 12px; font-weight: 600;">Invoice & Flight</div>
            </div>
        </div>

        <div style="overflow-x: auto;">
        <table class="table">
            <tr>
                <td>Customer Name</td>
                <td>{{ $booking->customer_name }}</td>
            </tr>
            <tr>
                <td>Helipad Route</td>
                <td>{{ $booking->routeLabel() }}</td>
            </tr>
            <tr>
                <td>Date of Flying</td>
                <td>{{ $booking->departure_at->format('d M Y') }} at {{ $booking->departure_at->format('h:i A') }} IST</td>
            </tr>
            <tr>
                <td>Flight Duration</td>
                <td>{{ number_format((float) $booking->flight_hours, 1) }} Total Hours</td>
            </tr>
            <tr>
                <td>Passenger Count</td>
                <td>{{ $booking->passengers }} Passengers</td>
            </tr>
            @if($booking->aircraft)
                <tr>
                    <td>Assigned Helicopter</td>
                    <td>{{ $booking->aircraft->type?->name ?? 'Helicopter' }} ({{ $booking->aircraft->registration_number }})</td>
                </tr>
            @endif
        </table>
        </div>

        <div class="price-box">
            <div style="font-size: 12px; font-weight: 600; text-transform: uppercase; color: #166534;">Total Amount (Statutory Taxes Included)</div>
            <div style="font-size: 32px; font-weight: 800; color: #15803d; margin: 4px 0;">₹{{ number_format((float) $booking->total_amount, 2) }}</div>
            <div style="font-size: 12px; color: #166534;">
                @if($booking->isPaid())
                    Paid via {{ $booking->payment_reference ?? 'Online Gateway' }} on {{ $booking->paid_at?->format('d M Y, h:i A') }} IST
                @else
                    Pending Payment Confirmation
                @endif
            </div>
        </div>

        @if($booking->isPaid())
            <div style="display: flex; gap: 12px; margin-top: 24px;">
                <a href="{{ route('customer.orders.package-invoice', $booking) }}" class="btn btn-invoice" style="flex: 1;">
                    📄 Download Tax Invoice (PDF)
                </a>
                <a href="{{ route('customer.orders.index') }}" class="btn btn-outline" style="flex: 1;">
                    Go to My Orders
                </a>
            </div>
        @elseif(in_array($booking->status, [\App\Enums\FlightStatus::PaymentPending, \App\Enums\FlightStatus::PaymentFailed], true))
            <div style="background: #f8fafc; border: 1px solid var(--line); border-radius: 10px; padding: 14px 16px; font-size: 13px; color: var(--text-secondary); margin-bottom: 16px; line-height: 1.55;">
                <strong>Before you pay:</strong> All flights are operated by independent DGCA-approved NSOP carriers and remain subject to operator approval, weather and required clearances. Please review our <a href="{{ route('terms') }}#cancellation-refund" style="color: var(--blue); text-decoration: underline; font-weight: 600;">Cancellation &amp; Refund Policy</a> and <a href="{{ route('terms') }}" style="color: var(--blue); text-decoration: underline; font-weight: 600;">Terms &amp; Conditions</a>.
            </div>
            @if(auth()->check() && auth()->id() === $booking->user_id)
                @if(! empty($razorpayConfigured))
                    <button type="button" id="pkg-pay-button" class="btn btn-pay">
                        Pay ₹{{ number_format((float) $booking->total_amount, 2) }} Securely with Razorpay →
                    </button>
                    <p id="pkg-payment-status" style="font-size: 12px; color: var(--muted); text-align: center; margin-top: 10px;">
                        256-bit encrypted Razorpay checkout. Once payment completes, the vendor is notified immediately for dispatch and your PDF Tax Invoice is unlocked.
                    </p>
                    <form id="pkg-razorpay-verify-form" method="POST" action="{{ route('packages.razorpay-verify', $booking) }}" style="display: none;">
                        @csrf
                        <input type="hidden" name="razorpay_order_id" id="pkg-rzp-order-id">
                        <input type="hidden" name="razorpay_payment_id" id="pkg-rzp-payment-id">
                        <input type="hidden" name="razorpay_signature" id="pkg-rzp-signature">
                    </form>
                @else
                    <form method="POST" action="{{ route('packages.simulate-payment', $booking) }}">
                        @csrf
                        <button type="submit" class="btn btn-pay">
                            Pay ₹{{ number_format((float) $booking->total_amount, 2) }} & Confirm Flight →
                        </button>
                    </form>
                    <p style="font-size: 12px; color: var(--muted); text-align: center; margin-top: 10px;">
                        Secure 256-bit encrypted checkout. Once payment completes, the vendor is re-notified for final clearance and your PDF invoice is generated immediately.
                    </p>
                @endif
            @else
                <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 14px 16px; color: #1e3a8a; font-size: 13.5px; margin-bottom: 14px;">
                    Please sign in with your booking email (<strong>{{ $booking->email }}</strong>) to complete secure online payment.
                </div>
                <a href="{{ route('login') }}" class="btn btn-pay" style="text-decoration: none;">
                    Sign In to Complete Payment →
                </a>
            @endif
        @else
            <!-- Pending vendor approval notice -->
            <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 16px; color: #92400e; font-size: 13.5px; line-height: 1.5;">
                <strong>Operator Check in Progress:</strong> Your booking request is currently with the helicopter operator flight dispatch desk. Once they review and confirm slot clearance, this screen will activate your payment button and send you an email alert.
            </div>
            <div style="display: flex; gap: 12px; margin-top: 20px;">
                <a href="{{ route('customer.orders.index') }}" class="btn btn-outline" style="flex: 1;">
                    View in Customer Portal
                </a>
                <!-- Quick approval simulation link for testing / admin demonstration -->
                @if(auth()->user()?->isSuperAdmin() || auth()->user()?->isAdmin() || auth()->user()?->isVendor())
                    <form method="POST" action="{{ route('admin.package-bookings.approve', $booking) }}" style="flex: 1;">
                        @csrf
                        <button type="submit" class="btn" style="width: 100%; background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe;">
                            [Admin/Vendor] Quick Approve Slot
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    @if(in_array($booking->status, [\App\Enums\FlightStatus::PaymentPending, \App\Enums\FlightStatus::PaymentFailed], true) && auth()->check() && auth()->id() === $booking->user_id && ! empty($razorpayConfigured))
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        <script>
            document.getElementById('pkg-pay-button')?.addEventListener('click', async function () {
                const button = this;
                const statusEl = document.getElementById('pkg-payment-status');
                button.disabled = true;
                statusEl.textContent = 'Initializing secure Razorpay checkout...';

                try {
                    const response = await fetch(@json(route('packages.razorpay-order', $booking)), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': @json(csrf_token()),
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                    });
                    const data = await response.json();
                    if (!response.ok || !data.order_id) {
                        throw new Error(data.message || 'Unable to start Razorpay checkout.');
                    }
                    if (typeof Razorpay === 'undefined') {
                        throw new Error('Razorpay script could not load. Please disable ad-blockers or try again.');
                    }

                    const checkout = new Razorpay({
                        key: data.key,
                        order_id: data.order_id,
                        amount: data.amount,
                        currency: data.currency,
                        name: data.name,
                        description: data.description,
                        prefill: data.prefill,
                        theme: { color: '#b79251' },
                        handler: function (res) {
                            statusEl.textContent = 'Verifying payment and unlocking your booking...';
                            document.getElementById('pkg-rzp-order-id').value = res.razorpay_order_id || '';
                            document.getElementById('pkg-rzp-payment-id').value = res.razorpay_payment_id || '';
                            document.getElementById('pkg-rzp-signature').value = res.razorpay_signature || '';
                            document.getElementById('pkg-razorpay-verify-form').submit();
                        },
                        modal: {
                            ondismiss: function () {
                                button.disabled = false;
                                statusEl.textContent = 'Checkout closed. Click the button above whenever you are ready to complete payment.';
                            },
                        },
                    });
                    checkout.open();
                } catch (err) {
                    button.disabled = false;
                    statusEl.textContent = err.message || 'Payment gateway unavailable. Please contact support.';
                }
            });
        </script>
    @endif
</body>
</html>
