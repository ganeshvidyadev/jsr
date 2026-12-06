{{-- Ordered list of a booking's stops with landing-site type and the permission note. Expects $booking (JsrBooking). --}}
@php($stopRows = $booking->stopList())
<ol class="booking-stops" style="list-style: none; margin: 0; padding: 0; display: grid; gap: 8px;">
    @foreach($stopRows as $index => $stop)
        @php($badge = match ($stop['location_type'] ?? 'non-airport') { 'airport' => ['Airport', '#e0f2fe', '#075985'], 'approved-helipad' => ['Helipad', '#dcfce7', '#166534'], default => [($stop['source'] ?? '') === 'google' ? 'Google location' : 'Non-helipad site', '#fef3c7', '#92400e'] })
        <li style="display: flex; gap: 10px; align-items: flex-start;">
            <span style="flex: 0 0 24px; height: 24px; border-radius: 50%; background: #0f172a; color: #fff; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center;">{{ $index + 1 }}</span>
            <span>
                <strong>{{ $stop['name'] ?? $stop['formatted_address'] }}</strong>
                <span style="display: inline-block; margin-left: 6px; padding: 1px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; background: {{ $badge[1] }}; color: {{ $badge[2] }};">{{ $badge[0] }}</span>
                @if(! empty($stop['formatted_address']) && $stop['formatted_address'] !== ($stop['name'] ?? null))
                    <br><small style="color: #64748b;">{{ $stop['formatted_address'] }}</small>
                @endif
            </span>
        </li>
    @endforeach
    @if($booking->trip_type === 'round-trip' && count($stopRows) > 0)
        <li style="color: #64748b; font-size: 13px; padding-left: 34px;">↩ Return to {{ $stopRows[0]['name'] ?? $stopRows[0]['formatted_address'] }}</li>
    @endif
</ol>
@if($booking->hasNonLandingSiteStop())
    <p class="permission-note" style="margin: 10px 0 0; padding: 8px 12px; border-radius: 8px; background: #fffbeb; border: 1px solid #fcd34d; color: #92400e; font-size: 13px; font-weight: 600;">{{ \App\Services\FlightEstimateService::PERMISSION_EXCLUDED_NOTE }}</p>
@endif
