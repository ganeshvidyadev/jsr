@php
    $targetAircraft = $aircraft ?? new \App\Models\Aircraft;
    $idPrefix = $prefix ?? 'aircraft-terms';
    $builderId = $builderId ?? ($idPrefix.'-slabs');
@endphp

<div data-booking-terms-box style="margin-top: 20px; display: grid; gap: 16px;">
    <div style="padding: 16px; border: 1px solid var(--border-light); border-radius: var(--radius-md); background: var(--bg-muted);">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 10px;">
            <div>
                <strong style="font-size: 13.5px;">Booking Terms (Visible During Booking)</strong>
                <div class="muted" style="font-size: 12px;">Enter one term per line. Displayed to customers during quotation &amp; booking.</div>
            </div>
            <button type="button" class="button button-secondary button-sm" data-load-standard-terms>Load Standard Booking Terms</button>
        </div>

        <label for="{{ $idPrefix }}-booking-terms" class="sr-only">Booking Terms</label>
        <textarea id="{{ $idPrefix }}-booking-terms" name="booking_terms" rows="6" data-terms-textarea placeholder="100% advance payment required at the time of booking.&#10;Payment in favour of JSR Aviation Private Limited&#10;Aircraft subject to availability and airworthiness.&#10;Quotation validity: 6 days.&#10;Airport handling, landing, parking and watch extension charges are applicable as per the airport.&#10;Crew halt: ₹55,000 for a halt exceeding 4 hours.&#10;Night halt: ₹75,000.">{{ old('booking_terms', $targetAircraft->booking_terms) }}</textarea>
    </div>

    @include('admin.partials.cancellation-slabs-builder', [
        'model' => $targetAircraft,
        'builderId' => $builderId,
    ])
</div>

@once
<script>
document.addEventListener('click', function (event) {
    const btn = event.target.closest('[data-load-standard-terms]');
    if (! btn) return;
    const box = btn.closest('[data-booking-terms-box]');
    const textarea = box?.querySelector('[data-terms-textarea]');
    if (! textarea) return;
    textarea.value = [
        '100% advance payment required at the time of booking.',
        'Payment in favour of JSR Aviation Private Limited.',
        'Aircraft subject to availability and airworthiness.',
        'Quotation validity: 6 days.',
        'Airport handling, landing, parking and watch extension charges are applicable as per the airport.',
        'Crew halt: ₹55,000 for a halt exceeding 4 hours.',
        'Night halt: ₹75,000.',
    ].join('\n');
});
</script>
@endonce
