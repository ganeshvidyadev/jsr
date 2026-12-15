<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $quotation->invoice_number ?: $quotation->booking_number }} - {{ $kind === 'receipt' ? 'Payment Receipt' : ($kind === 'invoice' ? 'Tax Invoice' : 'Final Booking Package') }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #0f172a; line-height: 1.5; margin: 22px; }
        h1 { font-size: 20px; margin: 0 0 8px; color: #0f172a; }
        h2 { font-size: 14px; color: #805b20; margin-top: 20px; margin-bottom: 8px; }
        .header { border-bottom: 2px solid #133b4d; padding-bottom: 14px; margin-bottom: 18px; }
        .brand { font-size: 18px; font-weight: bold; color: #133b4d; letter-spacing: 0.02em; }
        .doc-title { font-size: 16px; font-weight: bold; color: #133b4d; }
        .meta-row { margin-bottom: 16px; }
        .col-left { float: left; width: 48%; }
        .col-right { float: right; width: 48%; text-align: right; }
        .clearfix { clear: both; }
        table { width: 100%; border-collapse: collapse; margin: 14px 0; }
        th, td { padding: 8px; border-bottom: 1px solid #cbd5e1; text-align: left; }
        th { background: #f8fafc; font-size: 9.5px; text-transform: uppercase; color: #475569; }
        .money { text-align: right; white-space: nowrap; }
        .total-row th, .total-row td { font-size: 12px; font-weight: bold; color: #133b4d; border-top: 2px solid #94a3b8; background: #f8fafc; }
        a { color: #174e86; }
        .muted { color: #596674; }
        .notice { padding: 10px 12px; background: #fff5df; border-left: 3px solid #b79251; margin-top: 14px; font-size: 10px; }
        .paid-box { padding: 10px 12px; background: #ecfdf5; border-left: 3px solid #15803d; margin-top: 14px; font-size: 10px; color: #065f46; }
        .footer { margin-top: 28px; border-top: 1px solid #e2e8f0; padding-top: 12px; font-size: 9px; color: #64748b; text-align: center; }
        .page { page-break-before: always; }
        .preserve { white-space: pre-wrap; }
    </style>
</head>
<body>
@php
    $revision = $quotation->approvedRevision;
    $company = $quotation->company_snapshot ?? [];
    $companyName = $kind === 'invoice'
        ? 'JSR AVIATION PRIVATE LIMITED'
        : ($company['company_name'] ?? 'JSR AVIATION PRIVATE LIMITED');
    $companyAddress = ! empty($company['company_address'])
        ? $company['company_address']
        : 'Unit No. 309, 3rd Floor, Tower-A of Eleven Bay (former SAS Tower), Support Area, Medicity, Sector-38, Gurgaon 122001, Haryana, India';
    $companyEmail = ! empty($company['contact_email']) ? $company['contact_email'] : 'info@jsraviation.co.in';
    $companyPhone = ! empty($company['contact_phone']) ? $company['contact_phone'] : '+91 8595941674';
    $paymentRef = $quotation->payment_reference ?: ($quotation->payment?->gateway_payment_id ?: $quotation->payment?->reference);
@endphp

@if($kind === 'invoice')
    <div class="header">
        <div style="float: right; text-align: right;">
            <div class="doc-title">TAX INVOICE</div>
            <div>Invoice No: <strong>{{ $quotation->invoice_number }}</strong></div>
            <div>Booking Ref: <strong>{{ $quotation->booking_number }}</strong></div>
            <div>Invoice Date: {{ ($quotation->paid_at ?? $quotation->updated_at)->format('d M Y') }}</div>
            <div>Status: <strong style="color: #15803d;">PAID IN FULL</strong></div>
        </div>
        <div class="brand">JSR AVIATION PRIVATE LIMITED</div>
        <div class="muted" style="font-size: 9.5px; margin-top: 4px; max-width: 340px;">
            Aviation Charter Brokerage &amp; Management<br>
            {{ $companyAddress }}<br>
            Email: {{ $companyEmail }} | Phone: {{ $companyPhone }}
            @if(!empty($company['gst_number']))<br>GSTIN: <strong>{{ $company['gst_number'] }}</strong>@endif
        </div>
        <div class="clearfix"></div>
    </div>

    <div class="meta-row">
        <div class="col-left">
            <strong class="muted" style="text-transform: uppercase; font-size: 9px;">Billed To:</strong><br>
            <strong>{{ $quotation->customer_name }}</strong><br>
            Email: {{ $quotation->email }}<br>
            Phone: {{ $quotation->mobile }}
        </div>
        <div class="col-right">
            <strong class="muted" style="text-transform: uppercase; font-size: 9px;">Charter Flight Details:</strong><br>
            <strong>{{ $revision?->snapshot['service'] ?? $quotation->service?->name ?? 'Helicopter Charter' }}</strong><br>
            Route: {{ $quotation->routeLabel() }}<br>
            Departure: {{ $quotation->departure_at->format('d M Y H:i') }} {{ config('app.timezone') }}<br>
            @if($revision)
                Aircraft: {{ $revision->snapshot['helicopter'] ?? 'Helicopter' }} ({{ $revision->snapshot['registration'] ?? '' }})<br>
            @endif
            Passengers: {{ $quotation->passengers }}
        </div>
        <div class="clearfix"></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Charge Description</th>
                <th class="money">Amount ({{ $quotation->currency }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach($revision->charges() as $charge)
                @continue((float) $charge->amount == 0.0 && $charge->code !== 'flying')
                <tr>
                    <td>{{ $charge->label }}</td>
                    <td class="money">{{ $quotation->currency }} {{ number_format((float) $charge->amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total-row">
                <th>Total Paid (JSR AVIATION PRIVATE LIMITED)</th>
                <td class="money">{{ $quotation->currency }} {{ number_format((float) ($quotation->payment?->amount ?? $quotation->total_amount), 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="paid-box">
        <strong>Payment Verified &amp; Received by JSR AVIATION PRIVATE LIMITED</strong><br>
        Payment Reference: {{ $paymentRef ?? 'CONFIRMED' }}
        @if($quotation->payment_method) · Method: {{ ucwords(str_replace('_', ' ', $quotation->payment_method)) }}@endif
        @if($quotation->payment?->gateway_payment_id) · Gateway Ref: {{ $quotation->payment->gateway_payment_id }}@endif<br>
        Payment Date: {{ ($quotation->payment?->paid_at ?? $quotation->paid_at)?->format('d M Y H:i') }} {{ config('app.timezone') }}<br>
        Booking Status: {{ $quotation->status->label() }}
    </div>

    @if($quotation->payment && (float) $quotation->payment->refunded_amount > 0)
        <p class="notice">Refunded: {{ $quotation->currency }} {{ $quotation->payment->refunded_amount }} · {{ $quotation->payment->gateway_refund_id }}</p>
    @endif

    <div class="footer">
        &copy; {{ date('Y') }} JSR AVIATION PRIVATE LIMITED. Computer generated tax invoice. All flights are operated by DGCA-approved independent Non-Scheduled Operators (NSOP) and remain subject to weather, ATC clearances, and certified helipad permissions.
    </div>
@else
    <h1>{{ $kind === 'receipt' ? 'Payment receipt' : 'Final booking package' }}</h1>
    <p><strong>{{ $companyName }}</strong><br>{{ $companyAddress }}<br>{{ $companyEmail }} · {{ $companyPhone }}@if(!empty($company['gst_number']))<br>GST: {{ $company['gst_number'] }}@endif</p>
    <p>Invoice: {{ $quotation->invoice_number }} · Booking: {{ $quotation->booking_number }}<br>Invoice date: {{ ($quotation->paid_at ?? $quotation->updated_at)->format('d M Y') }}<br>Customer: {{ $quotation->customer_name }}<br>{{ $quotation->email }} · {{ $quotation->mobile }}</p>
    <p>Service: {{ $revision->snapshot['service'] ?? $quotation->service?->name }}<br>Route: {{ $quotation->routeLabel() }}<br>Departure: {{ $quotation->departure_at->format('d M Y H:i') }} {{ config('app.timezone') }}</p>
    <table><thead><tr><th>Description</th><th class="money">{{ $quotation->currency }}</th></tr></thead><tbody>@foreach($revision->charges() as $charge)<tr><td>{{ $charge->label }}</td><td class="money">{{ number_format((float) $charge->amount, 2) }}</td></tr>@endforeach</tbody></table>
    <p><strong>Total paid: {{ $quotation->currency }} {{ number_format((float) ($quotation->payment?->amount ?? $quotation->total_amount), 2) }}</strong><br>Payment reference: {{ $paymentRef }}<br>@if($quotation->payment?->gateway_payment_id)Gateway reference: {{ $quotation->payment->gateway_payment_id }}<br>@endif Payment verified: {{ ($quotation->payment?->paid_at ?? $quotation->paid_at)?->format('d M Y H:i') }}</p>
    @if($quotation->payment && (float) $quotation->payment->refunded_amount > 0)<p>Refunded: {{ $quotation->currency }} {{ $quotation->payment->refunded_amount }} · {{ $quotation->payment->gateway_refund_id }}</p>@endif
    <p class="notice">Booking status: {{ $quotation->status->label() }}. @if(!$quotation->confirmed_at)Payment alone does not confirm a booking. Final operational confirmation is required.@endif</p>
    @if($kind === 'package')
        @php($instructions = $quotation->instructions)
        <div class="page"></div><h1>Booking details and instructions</h1>
        <p>Booking {{ $quotation->booking_number }} · Operator: {{ $revision->assignment->operator->company_name }}<br>Helicopter: {{ $revision->snapshot['helicopter'] }} · {{ $revision->snapshot['registration'] }}<br>Passenger count: {{ $quotation->passengers }}<br>Reporting time: {{ $instructions['reporting_at'] }} {{ config('app.timezone') }}<br>Departure: {{ $quotation->departure_at->format('d M Y H:i') }} {{ config('app.timezone') }}</p>
        <h2>Pick-up instructions</h2><p class="preserve">{{ $instructions['pickup_address'] }}</p><p><a href="https://www.google.com/maps/search/?api=1&amp;query={{ $instructions['pickup_latitude'] }},{{ $instructions['pickup_longitude'] }}">Open reporting location in Google Maps</a><br>Contact: {{ $instructions['pickup_contact'] }} · {{ $instructions['pickup_phone'] }}</p>
        <p>Identification: {{ $instructions['identification'] }}</p><p>Security: {{ $instructions['security'] }}</p><p>Baggage: {{ $instructions['baggage_rules'] }}</p>
        <h2>Drop-off instructions</h2><p class="preserve">{{ $instructions['dropoff_address'] }}</p><p><a href="https://www.google.com/maps/search/?api=1&amp;query={{ $instructions['dropoff_latitude'] }},{{ $instructions['dropoff_longitude'] }}">Open drop-off location in Google Maps</a><br>Contact: {{ $instructions['dropoff_contact'] }} · {{ $instructions['dropoff_phone'] }}</p><p>Ground transfer: {{ $instructions['ground_transfer'] }}</p><p>Exit and safety: {{ $instructions['exit_instructions'] }}</p>
        <h2>Policies</h2>@foreach(['privacy_url'=>'Privacy policy','terms_url'=>'Terms and conditions','cancellation_url'=>'Cancellation and refund policy','weather_url'=>'Weather policy','permission_url'=>'Permission and operational policy'] as $key=>$label)<p>@if(!empty($company[$key]))<a href="{{ $company[$key] }}">{{ $label }}</a>@else{{ $label }}@endif</p>@endforeach
        <p class="notice">Booking remains subject to weather, aviation rules, landing permissions, operational feasibility and helicopter availability.</p>
    @endif
@endif
</body>
</html>
