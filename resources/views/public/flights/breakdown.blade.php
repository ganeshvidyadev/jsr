<div class="grid">
<div><p class="eyebrow">Proposed route</p>@include('partials.booking-stops', ['booking' => $quotation])<p>{{ $quotation->trip_type === 'round-trip' ? 'Round trip' : (count($quotation->stopList()) > 2 ? 'Multi-stop' : 'One-way') }} · {{ $quotation->passengers }} passengers</p></div>
<div><p class="eyebrow">Schedule & helicopter</p><p>{{ $quotation->departure_at->format('d M Y, H:i') }} ({{ config('app.timezone') }})</p>@if($quotation->return_at)<p>Return: {{ $quotation->return_at->format('d M Y, H:i') }}</p>@endif<p>{{ $revision->snapshot['service'] }} · {{ $revision->snapshot['helicopter'] }}</p></div>
<div><strong>{{ number_format($revision->air_distance_km, 1) }} km</strong><p class="small muted">Total air distance @if(!empty($revision->snapshot['legs_km']))({{ implode(' + ', array_map(fn ($leg) => number_format($leg, 1), $revision->snapshot['legs_km'])) }} km)@endif</p></div>
<div><strong>{{ number_format($revision->flight_hours, 2) }} flying hours · {{ number_format($revision->billable_hours, 2) }} billable hours</strong><p class="small muted">Ferry: {{ number_format($revision->ferry_hours, 2) }} hours · INR {{ number_format($revision->hourly_price, 2) }} / hour</p></div>
</div>
<div class="scroll"><table><thead><tr><th>Charge</th><th class="money">{{ $revision->currency }}</th>@if($revision->kind !== 'estimate')<th class="money">Original estimate</th><th class="money">Change</th>@endif</tr></thead><tbody>
@php($originalCharges = $quotation->revisions->first()->charges()->keyBy('code'))
@foreach($revision->charges() as $charge)
<tr><td>{{ $charge->label }}</td><td class="money">{{ number_format($charge->amount, 2) }}</td>@if($revision->kind !== 'estimate')<td class="money">{{ number_format($originalCharges->get($charge->code)?->amount ?? 0, 2) }}</td><td class="money">{{ number_format((float) $charge->amount - (float) ($originalCharges->get($charge->code)?->amount ?? 0), 2) }}</td>@endif</tr>
@endforeach
</tbody><tfoot><tr><th>{{ $revision->kind === 'estimate' ? 'Estimated total' : 'Final payable total' }}</th><td class="money total">{{ $revision->currency }} {{ number_format($revision->total, 2) }}</td></tr></tfoot></table></div>
@if($revision->permission_cost_unknown)<p class="notice">{{ \App\Services\FlightEstimateService::PERMISSION_EXCLUDED_NOTE }} Permission and landing expenses are subject to actual approval and site requirements.</p>@endif
@if($revision->permission_required)<p class="notice">Non-airport site inspection and relevant authority permissions are required. This quotation does not confirm that the proposed site is suitable for landing.</p>@endif
