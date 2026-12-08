<!DOCTYPE html><html lang="en"><body style="font-family:Arial,sans-serif;color:#14243a;line-height:1.6">
<h1>{{ $delivery->subject }}</h1>
@if(! empty($templateBodyHtml))
<div style="margin-bottom:16px;padding:16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">{!! $templateBodyHtml !!}</div>
@endif
<p>{{ $delivery->message }}</p><p><strong>Reference: {{ $quotation->reference }}</strong></p>
<p>{{ $quotation->service->name }} · {{ $quotation->routeLabel() }}</p>
<p>Departure: {{ $quotation->departure_at->format('d M Y H:i') }} {{ config('app.timezone') }} · {{ $quotation->passengers }} passengers · {{ $quotation->baggage_kg }} kg baggage</p>
@php($revision = $quotation->approvedRevision ?? $quotation->revisions->first())
<p>{{ $revision->snapshot['helicopter'] }} · {{ $revision->air_distance_km }} km total air distance · {{ $revision->flight_hours }} flying hours</p>
@if($delivery->audience === 'operator')<p>@foreach($quotation->stopList() as $index => $stop)Stop {{ $index + 1 }} ({{ $stop['name'] }}): {{ $stop['latitude'] }}, {{ $stop['longitude'] }}<br>@endforeach Combined passenger weight: {{ $quotation->passenger_weight_kg }} kg</p>@endif
<table cellpadding="8"><thead><tr><th>Charge</th><th>{{ $revision->currency }}</th></tr></thead><tbody>@foreach($revision->charges() as $charge)<tr><td>{{ $charge->label }}</td><td>{{ number_format($charge->amount,2) }}</td></tr>@endforeach</tbody></table>
<p><strong>Total: {{ $revision->currency }} {{ number_format($revision->total,2) }}</strong></p>
@if($revision->valid_until)<p>Valid until {{ $revision->valid_until->format('d M Y H:i') }} {{ config('app.timezone') }}. The secure review page shows all changes from the original estimate.</p>@endif
@if($revision->permission_required)<p>Site inspection and operator / authority landing approvals are required. This quotation does not confirm landing suitability.</p>@endif
@if($revision->permission_cost_unknown)<p><strong>{{ \App\Services\FlightEstimateService::PERMISSION_EXCLUDED_NOTE }}</strong> Permission and landing expenses are subject to actual approval and site requirements.</p>@endif
<p><a href="{{ $link }}">Securely review request, status and available documents</a></p>
@if($quotation->booking_number && $delivery->audience === 'customer')
<p>Booking {{ $quotation->booking_number }} · {{ $quotation->status->label() }}</p>
@foreach(['receipt'=>'Payment receipt','invoice'=>'Invoice'] as $kind=>$label)<p><a href="{{ URL::temporarySignedRoute('flights.document', now()->addDays(7), ['quotation'=>$quotation,'kind'=>$kind]) }}">{{ $label }} (PDF)</a></p>@endforeach
@if($quotation->status->value === 'BOOKING_CONFIRMED')<p><a href="{{ URL::temporarySignedRoute('flights.document', now()->addDays(7), ['quotation'=>$quotation,'kind'=>'package']) }}">Final booking package, policies and pickup / drop-off instructions (PDF)</a></p>@endif
@endif
<p>{{ \App\Services\FlightEstimateService::DISCLAIMER }}</p>
<p>Booking is not confirmed until payment succeeds and the operator receives and confirms the final booking request. Keep this time-limited link private.</p>
</body></html>
