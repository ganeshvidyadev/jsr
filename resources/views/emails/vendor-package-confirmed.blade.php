<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 30px; }
        .card { max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 36px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); }
        .logo { font-size: 20px; font-weight: 800; color: #1e40af; letter-spacing: -0.02em; margin-bottom: 24px; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; background: #ecfdf5; color: #065f46; }
        .details-table { width: 100%; border-collapse: collapse; margin: 24px 0; font-size: 14px; }
        .details-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; }
        .details-table td:first-child { color: #64748b; font-weight: 500; width: 40%; }
        .details-table td:last-child { font-weight: 600; color: #0f172a; }
        .button { display: inline-block; background: #1e40af; color: #ffffff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; }
        .footer { font-size: 12px; color: #64748b; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px; text-align: center; }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo">JSR AVIATION</div>
        <span class="badge">Payment Confirmed & Slot Locked</span>
        <h2 style="margin: 12px 0 8px; font-size: 20px;">Customer Payment Received - Ready for Dispatch</h2>
        <p style="color: #475569; font-size: 14.5px; line-height: 1.5; margin: 0;">
            Payment has been successfully processed for booking <strong>{{ $booking->booking_number }}</strong>. Please ensure the aircraft and pilot crew are rostered and flight clearance is dispatched.
        </p>

        <table class="details-table">
            <tr>
                <td>Booking Reference</td>
                <td>{{ $booking->booking_number }}</td>
            </tr>
            <tr>
                <td>Transaction ID / Reference</td>
                <td>{{ $booking->payment_id ?? 'JSR-TXN-' . $booking->id }}</td>
            </tr>
            <tr>
                <td>Package</td>
                <td>{{ $booking->package->name ?? 'Helicopter Package' }}</td>
            </tr>
            <tr>
                <td>Route</td>
                <td>{{ $booking->origin_helipad }} &rarr; {{ $booking->destination_venue ?? 'Return to base' }}</td>
            </tr>
            <tr>
                <td>Flight Date & Time</td>
                <td>{{ $booking->departure_date?->format('d M Y') }} at {{ $booking->departure_time ?? 'Confirmed Time' }}</td>
            </tr>
            <tr>
                <td>Passenger Contact</td>
                <td>{{ $booking->customer_name }} | {{ $booking->customer_phone }}</td>
            </tr>
        </table>

        <div style="text-align: center; margin-top: 24px;">
            <a href="{{ route('admin.package-bookings.show', $booking) }}" class="button" style="color: #ffffff;">Open Operations Dashboard</a>
        </div>

        <div class="footer">
            © {{ date('Y') }} JSR Aviation Private Charter Network.<br>
            All charter arrangements operated by DGCA-approved independent NSOP carriers.
        </div>
    </div>
</body>
</html>
