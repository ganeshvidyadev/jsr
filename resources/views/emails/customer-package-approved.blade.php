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
        .price-box { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 18px; text-align: center; margin: 20px 0; }
        .price-val { font-size: 28px; font-weight: 800; color: #15803d; }
        .button { display: inline-block; background: #16a34a; color: #ffffff; padding: 14px 28px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 15px; }
        .footer { font-size: 12px; color: #64748b; margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 16px; text-align: center; }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo">JSR AVIATION</div>
        <span class="badge">Charter Slot Approved</span>
        <h2 style="margin: 12px 0 8px; font-size: 20px;">Your Helicopter Booking is Confirmed by Operator</h2>
        <p style="color: #475569; font-size: 14.5px; line-height: 1.5; margin: 0;">
            Dear {{ $booking->customer_name }},<br>
            The helicopter operator has verified aircraft availability and approved your charter slot for <strong>{{ $booking->package->name ?? 'Helicopter Charter' }}</strong>.
        </p>

        <table class="details-table">
            <tr>
                <td>Booking Reference</td>
                <td>{{ $booking->booking_number }}</td>
            </tr>
            <tr>
                <td>Departure Helipad</td>
                <td>{{ $booking->origin_helipad }}</td>
            </tr>
            <tr>
                <td>Destination / Venue</td>
                <td>{{ $booking->destination_venue ?? 'As per itinerary' }}</td>
            </tr>
            <tr>
                <td>Date of Flying</td>
                <td>{{ $booking->departure_date?->format('d M Y') }} at {{ $booking->departure_time ?? 'Confirmed Time' }}</td>
            </tr>
            <tr>
                <td>Passengers</td>
                <td>{{ $booking->passengers }} Pax</td>
            </tr>
        </table>

        <div class="price-box">
            <div style="font-size: 13px; color: #475569; margin-bottom: 4px;">Total Payable Amount (All Applicable Taxes Included)</div>
            <div class="price-val">₹{{ number_format((float) $booking->total_amount, 2) }}</div>
        </div>

        <div style="text-align: center; margin-top: 24px;">
            <a href="{{ $paymentUrl }}" class="button" style="color: #ffffff;">Complete Payment & Secure Charter</a>
        </div>

        <p style="font-size: 13px; color: #64748b; text-align: center; margin-top: 16px;">
            Once payment is received, your flight confirmation and official tax invoice will be immediately accessible in your customer dashboard.
        </p>

        <div class="footer">
            © {{ date('Y') }} JSR Aviation Private Charter Network.<br>
            24x7 Aviation Desk: support@jsraviation.com | +91 98765 43210
        </div>
    </div>
</body>
</html>
