<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>{{ $quotation->booking->number }}</title>
<style>body{font-family:DejaVu Sans,sans-serif;font-size:10px;color:#172638;line-height:1.5}h1{font-size:22px}h2{font-size:15px;color:#805b20;margin-top:22px}table{width:100%;border-collapse:collapse}th,td{padding:7px;border-bottom:1px solid #ccd3dc;text-align:left}a{color:#174e86}.muted{color:#596674}.notice{padding:10px;background:#fff5df}.page{page-break-before:always}.preserve{white-space:pre-wrap}</style></head><body>
@php($booking=$quotation->booking)
@php($revision=$quotation->approvedRevision)
@php($company=$booking->company_snapshot)
<h1>{{ $kind === 'receipt' ? 'Payment receipt' : ($kind === 'invoice' ? 'Invoice' : 'Final booking package') }}</h1>
<p><strong>{{ $company['company_name'] ?? 'AeroBroker India' }}</strong><br>{{ $company['company_address'] ?? '' }}<br>{{ $company['contact_email'] ?? '' }} · {{ $company['contact_phone'] ?? '' }}@if(!empty($company['gst_number']))<br>GST: {{ $company['gst_number'] }}@endif</p>
<p>Invoice: {{ $booking->invoice_number }} · Booking: {{ $booking->number }}<br>Invoice date: {{ $booking->created_at->format('d M Y') }}<br>Customer: {{ $quotation->customer_name }}<br>{{ $quotation->email }} · {{ $quotation->mobile }}</p>
<p>Service: {{ $revision->snapshot['service'] }}<br>Route: {{ $quotation->pickup['formatted_address'] }} → {{ $quotation->dropoff['formatted_address'] }}<br>Departure: {{ $quotation->departure_at->format('d M Y H:i') }} {{ config('app.timezone') }}</p>
<table><thead><tr><th>Description</th><th>{{ $quotation->currency }}</th></tr></thead><tbody>@foreach($revision->charges() as $charge)<tr><td>{{ $charge->label }}</td><td>{{ number_format($charge->amount,2) }}</td></tr>@endforeach</tbody></table>
<p><strong>Total paid: {{ $quotation->currency }} {{ number_format($quotation->payment->amount,2) }}</strong><br>Payment reference: {{ $quotation->payment->reference }}<br>Gateway reference: {{ $quotation->payment->gateway_payment_id }}<br>Payment verified: {{ $quotation->payment->paid_at->format('d M Y H:i') }}</p>
@if($quotation->payment->refunded_amount > 0)<p>Refunded: {{ $quotation->currency }} {{ $quotation->payment->refunded_amount }} · {{ $quotation->payment->gateway_refund_id }}</p>@endif
<p class="notice">Booking status: {{ str_replace('_',' ',$booking->status->value) }}. @if(!$booking->confirmed_at)Payment alone does not confirm a booking. Final operational confirmation is required.@endif</p>
@if($kind === 'package')
@php($instructions=$booking->instructions)
<div class="page"></div><h1>Booking details and instructions</h1>
<p>Booking {{ $booking->number }} · Operator: {{ $revision->assignment->operator->company_name }}<br>Helicopter: {{ $revision->snapshot['helicopter'] }} · {{ $revision->snapshot['registration'] }}<br>Passenger count: {{ $quotation->passengers }}<br>Reporting time: {{ $instructions['reporting_at'] }} {{ config('app.timezone') }}<br>Departure: {{ $quotation->departure_at->format('d M Y H:i') }} {{ config('app.timezone') }}</p>
<h2>Pick-up instructions</h2><p class="preserve">{{ $instructions['pickup_address'] }}</p><p><a href="https://www.google.com/maps/search/?api=1&amp;query={{ $instructions['pickup_latitude'] }},{{ $instructions['pickup_longitude'] }}">Open reporting location in Google Maps</a><br>Contact: {{ $instructions['pickup_contact'] }} · {{ $instructions['pickup_phone'] }}</p>
<p>Identification: {{ $instructions['identification'] }}</p><p>Security: {{ $instructions['security'] }}</p><p>Baggage: {{ $instructions['baggage_rules'] }}</p>
<h2>Drop-off instructions</h2><p class="preserve">{{ $instructions['dropoff_address'] }}</p><p><a href="https://www.google.com/maps/search/?api=1&amp;query={{ $instructions['dropoff_latitude'] }},{{ $instructions['dropoff_longitude'] }}">Open drop-off location in Google Maps</a><br>Contact: {{ $instructions['dropoff_contact'] }} · {{ $instructions['dropoff_phone'] }}</p><p>Ground transfer: {{ $instructions['ground_transfer'] }}</p><p>Exit and safety: {{ $instructions['exit_instructions'] }}</p>
<h2>Policies</h2>@foreach(['privacy_url'=>'Privacy policy','terms_url'=>'Terms and conditions','cancellation_url'=>'Cancellation and refund policy','weather_url'=>'Weather policy','permission_url'=>'Permission and operational policy'] as $key=>$label)<p><a href="{{ $company[$key] }}">{{ $label }}</a></p>@endforeach
<p class="notice">Booking remains subject to weather, aviation rules, landing permissions, operational feasibility and helicopter availability.</p>
@endif
</body></html>
