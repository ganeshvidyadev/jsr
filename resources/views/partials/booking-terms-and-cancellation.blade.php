@php
    $terms = $bookingTerms ?? [];
    $slabs = $cancellationSlabs ?? [];
    $policy = $cancellationPolicy ?? null;
@endphp

@if(! empty($terms) || ! empty($slabs) || filled($policy))
    <div style="margin-top: 16px; display: grid; gap: 14px;">
        @if(! empty($terms))
            <div>
                <h3 style="margin: 0 0 8px; font-size: 14px; font-weight: 700;">Key Booking Terms</h3>
                <ul style="margin: 0; padding-left: 20px; font-size: 13.5px; line-height: 1.6;">
                    @foreach($terms as $term)
                        <li>{{ $term }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(! empty($slabs) || filled($policy))
            <div>
                <h3 style="margin: 0 0 8px; font-size: 14px; font-weight: 700;">Cancellation Policy</h3>
                @if(! empty($slabs))
                    <ul style="margin: 0; padding-left: 20px; font-size: 13.5px; line-height: 1.6;">
                        @foreach($slabs as $slab)
                            <li>
                                <strong>{{ $slab['window'] ?? '-' }}:</strong>
                                {{ rtrim(rtrim(number_format((float) ($slab['penalty_percent'] ?? 0), 2), '0'), '.') }}%
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if(filled($policy))
                    <p class="small muted" style="margin: 8px 0 0; white-space: pre-line;">{{ $policy }}</p>
                @endif
            </div>
        @endif
    </div>
@endif
