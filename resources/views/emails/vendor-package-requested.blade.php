<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 30px; }
        .card { max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 36px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); }
        .logo { font-size: 20px; font-weight: 800; color: #1e40af; letter-spacing: -0.02em; margin-bottom: 24px; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; background: #eff6ff; color: #1e40af; }
        .details-table { width: 100%; border-collapse: collapse; margin: 24px 0; font-size: 14px; }
        .details-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; }
        .details-table td:first-child { color: #64748b; font-weight: 500; width: 40%; }
        .details-table td:last-child { font-weight: 600; color: #0f172a; }
        .button { display: inline-block; background: #1e40af; color: #ffffff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; margin-top: 16px; }
        .footer { font-size: 12px; color: #64748b; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px; text-align: center; }
        .alert-box { background: #fffbeb; border: 1px solid #fef3c7; color: #92400e; padding: 12px; border-radius: 6px; font-size: 13px; margin-top: 16px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo">JSR AVIATION</div>
        <span class="badge">Action Required: Vendor Approval</span>
        <h2 style="margin: 12px 0 8px; font-size: 20px;">New Charter Package Booking Request</h2>
        <p style="color: #475569; font-size: 14.5px; line-height: 1.5; margin: 0;">
            A new helicopter package booking has been requested. Please review the flight details and approve the slot availability.
        </p>

        <table class="details-table">
            <tr>
                <td>Booking Reference</td>
                <td>{{ $booking->booking_number }}</td>
            </tr>
            <tr>
                <td>Package</td>
                <td>{{ $booking->package->name ?? 'Custom Package' }}</td>
            </tr>
            <tr>
                <td>Base Helipad / Origin</td>
                <td>{{ $booking->origin_helipad }}</td>
            </tr>
            <tr>
                <td>Destination / Venue</td>
                <td>{{ $booking->destination_venue ?? 'As per itinerary' }}</td>
            </tr>
            <tr>
                <td>Flight Date & Time</td>
                <td>{{ $booking->departure_date?->format('d M Y') }} at {{ $booking->departure_time ?? 'TBD' }}</td>
            </tr>
            <tr>
                <td>Passenger Count</td>
                <td>{{ $booking->passengers }} Passengers</td>
            </tr>
            <tr>
                <td>Estimated Flight Time</td>
                <td>{{ number_format((float) $booking->flight_hours, 1) }} Hours</td>
            </tr>
            <tr>
                <td>Customer Name</td>
                <td>{{ $booking->customer_name }}</td>
            </tr>
            <tr>
                <td>Customer Contact</td>
                <td>{{ $booking->customer_phone }} ({{ $booking->customer_email }})</td>
            </tr>
        </table>

        @if($booking->package && $booking->package->package_type === 'wedding_entry')
            <div class="alert-box">
                <strong>Special Event Notice:</strong> Route covers ferry from {{ $booking->origin_helipad }} to venue and return to base. Note: Location permission clearances (DM/SDM, Police, Fire NOC) are excluded from base quote.
            </div>
        @endif

        <div style="text-align: center; margin-top: 24px;">
            <a href="{{ route('admin.package-bookings.show', $booking) }}" class="button" style="color: #ffffff;">Review & Approve in Vendor Portal</a>
        </div>

        <div class="footer">
            © {{ date('Y') }} JSR Aviation Private Charter Network.<br>
            Sent automatically to assigned vendor operations desk.
        </div>
    </div>
</body>
</html>
