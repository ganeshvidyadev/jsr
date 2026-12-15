<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $booking->booking_number }} - Tax Invoice</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; line-height: 1.5; margin: 25px; }
        .header { border-bottom: 2px solid #1e40af; padding-bottom: 15px; margin-bottom: 20px; }
        .brand { font-size: 20px; font-weight: bold; color: #1e40af; }
        .title { font-size: 16px; font-weight: bold; margin-top: 5px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 9px 8px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        th { background: #f8fafc; font-size: 10px; text-transform: uppercase; color: #475569; }
        .money { text-align: right; white-space: nowrap; }
        .total-row th, .total-row td { font-size: 13px; font-weight: bold; color: #1e40af; border-top: 2px solid #cbd5e1; }
        .notice { background: #eff6ff; border-left: 4px solid #3b82f6; padding: 10px 14px; font-size: 10.5px; color: #1e40af; margin-top: 20px; }
        .footer { margin-top: 40px; border-top: 1px solid #e2e8f0; padding-top: 15px; font-size: 9.5px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div style="float: right; text-align: right;">
            <div class="title">TAX INVOICE</div>
            <div>Invoice Ref: <strong>{{ $booking->booking_number }}</strong></div>
            <div>Date: {{ $booking->paid_at ? $booking->paid_at->format('d M Y') : $booking->created_at->format('d M Y') }}</div>
            <div>Payment: <strong>PAID IN FULL</strong></div>
        </div>
        <div class="brand">JSR AVIATION PRIVATE LIMITED</div>
        <div style="color: #64748b; font-size: 10px; margin-top: 4px;">
            Aviation Charter Brokerage & Management<br>
            Unit No. 309, 3rd Floor, Tower-A of Eleven Bay (former SAS Tower), Support Area, Medicity, Sector-38, Gurgaon 122001<br>
            Email: info@jsraviation.co.in | Phone: <a href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer" style="color: inherit; text-decoration: none;">+91 8595941674</a>
        </div>
        <div style="clear: both;"></div>
    </div>

    <div style="margin-bottom: 20px;">
        <div style="float: left; width: 48%;">
            <strong style="color: #475569; text-transform: uppercase; font-size: 9.5px;">Billed To:</strong><br>
            <strong>{{ $booking->customer_name }}</strong><br>
            Email: {{ $booking->email }}<br>
            Phone: {{ $booking->mobile }}
        </div>
        <div style="float: right; width: 48%; text-align: right;">
            <strong style="color: #475569; text-transform: uppercase; font-size: 9.5px;">Flight Package Details:</strong><br>
            <strong>{{ $booking->package->name }}</strong><br>
            Travel Date: {{ $booking->departure_at->format('d M Y') }}<br>
            Routing: {{ $booking->routeLabel() }}<br>
            Passengers: {{ $booking->passengers }}
        </div>
        <div style="clear: both;"></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Item / Description</th>
                <th>Flight Hours</th>
                <th class="money">Rate / Hr (INR)</th>
                <th class="money">Total (INR)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>{{ $booking->package->name }}</strong><br>
                    <span style="color: #64748b; font-size: 9.5px;">
                        Helicopter Charter arranged with DGCA NSOP operating carrier.
                        @if($booking->package->location_permission_note)
                            <br><em>{{ $booking->package->location_permission_note }}</em>
                        @endif
                    </span>
                </td>
                <td>{{ number_format($booking->flight_hours, 1) }} hrs</td>
                <td class="money">₹{{ number_format($booking->hourly_rate, 2) }}</td>
                <td class="money">₹{{ number_format($booking->total_amount, 2) }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr class="total-row">
                <th colspan="3">Total Paid Amount:</th>
                <td class="money">₹{{ number_format($booking->total_amount, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="notice">
        <strong>Payment Status: Verified & Paid</strong><br>
        Transaction Ref: {{ $booking->payment_reference ?: 'GATEWAY-CONFIRMED' }}<br>
        Note: Helicopter flights remain subject to weather minimums, air traffic clearances, daylight operations, and certified helipad safety standards.
    </div>

    <div class="footer">
        © {{ date('Y') }} JSR AVIATION PRIVATE LIMITED. Computer generated tax invoice. All flights operated by DGCA-approved independent Non-Scheduled Operators (NSOP).
    </div>
</body>
</html>
