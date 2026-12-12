@php
    $slabs = old('cancellation_slabs', $operator->cancellation_slabs ?? []);
    if (! is_array($slabs)) {
        $slabs = [];
    }
    $builderId = $builderId ?? 'cancellation-slabs-builder';
@endphp

<div class="form-grid" style="margin-bottom: 20px;">
    <div>
        <label for="{{ $builderId }}-quotation-validity">Quotation Validity (Days)</label>
        <input id="{{ $builderId }}-quotation-validity" name="quotation_validity_days" type="number" min="1" max="365" value="{{ old('quotation_validity_days', $operator->quotation_validity_days) }}" placeholder="e.g. 7">
    </div>
    <div>
        <label for="{{ $builderId }}-min-hours">Default Minimum Billing (Hours / Day)</label>
        <input id="{{ $builderId }}-min-hours" name="default_minimum_hours" type="number" step="0.5" min="0" max="100" value="{{ old('default_minimum_hours', $operator->default_minimum_hours) }}" placeholder="e.g. 2">
    </div>
    <div>
        <label for="{{ $builderId }}-crew-halt">Default Crew Halt Charge (INR ₹)</label>
        <input id="{{ $builderId }}-crew-halt" name="default_crew_halt_charge" type="number" step="0.01" min="0" value="{{ old('default_crew_halt_charge', $operator->default_crew_halt_charge) }}" placeholder="e.g. 55000">
    </div>
    <div>
        <label for="{{ $builderId }}-night-halt">Default Night Halt Charge (INR ₹)</label>
        <input id="{{ $builderId }}-night-halt" name="default_night_halt_charge" type="number" step="0.01" min="0" value="{{ old('default_night_halt_charge', $operator->default_night_halt_charge) }}" placeholder="e.g. 75000">
    </div>
    <div>
        <label for="{{ $builderId }}-baggage">Default Min Baggage Allowance (kg / pax)</label>
        <input id="{{ $builderId }}-baggage" name="default_baggage_allowance_kg" type="number" step="0.5" min="0" max="1000" value="{{ old('default_baggage_allowance_kg', $operator->default_baggage_allowance_kg) }}" placeholder="e.g. 15">
    </div>
    <div class="full-width">
        <label for="{{ $builderId }}-payment-terms">Payment &amp; Booking Terms</label>
        <textarea id="{{ $builderId }}-payment-terms" name="payment_terms" rows="3" placeholder="e.g. 100% advance payment at booking. Net-rate / partner margin allowed. Airport handling, landing, parking &amp; watch extension extra as per airport.">{{ old('payment_terms', $operator->payment_terms) }}</textarea>
    </div>
</div>

<div id="{{ $builderId }}" data-slab-builder style="padding: 16px; border: 1px solid var(--border-light); border-radius: var(--radius-md); background: var(--bg-muted);">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px;">
        <div>
            <strong style="font-size: 13.5px;">Cancellation Penalty Tiers</strong>
            <div class="muted" style="font-size: 12px;">Define cancellation fee percentages by notice window before departure.</div>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button type="button" class="button button-secondary button-sm" data-load-standard-slabs>Load Standard Tiers</button>
            <button type="button" class="button button-secondary button-sm" data-add-slab>+ Add Tier</button>
        </div>
    </div>

    <div data-slab-rows style="display: grid; gap: 8px;">
        @foreach($slabs as $idx => $slab)
            <div data-slab-row style="display: grid; grid-template-columns: minmax(0, 2fr) minmax(120px, 1fr) auto; gap: 10px; align-items: center;">
                <input name="cancellation_slabs[{{ $idx }}][window]" value="{{ $slab['window'] ?? '' }}" placeholder="e.g. 48–24 hours before departure" aria-label="Cancellation window">
                <div style="display: flex; align-items: center; gap: 6px;">
                    <input name="cancellation_slabs[{{ $idx }}][penalty_percent]" type="number" step="0.01" min="0" max="100" value="{{ $slab['penalty_percent'] ?? '' }}" placeholder="10" aria-label="Penalty percentage">
                    <span class="muted" style="font-weight: 600;">%</span>
                </div>
                <button type="button" class="button button-danger button-sm" data-remove-slab aria-label="Remove tier">Remove</button>
            </div>
        @endforeach
    </div>

    <p class="muted" data-empty-slabs style="margin: 8px 0 0; font-size: 12.5px; {{ count($slabs) > 0 ? 'display: none;' : '' }}">
        No cancellation tiers added yet. Click <strong>Load Standard Tiers</strong> or <strong>+ Add Tier</strong>.
    </p>

    <div style="margin-top: 14px;">
        <label for="{{ $builderId }}-policy-notes">Cancellation &amp; Weather Policy Notes</label>
        <textarea id="{{ $builderId }}-policy-notes" name="cancellation_policy" rows="3" placeholder="Weather / force majeure refund rules, rescheduling terms, or additional cancellation conditions...">{{ old('cancellation_policy', $operator->cancellation_policy) }}</textarea>
    </div>
</div>

@once
<script>
document.addEventListener('DOMContentLoaded', function () {
    const standardSlabs = [
        { window: '48–24 hours', penalty_percent: 10 },
        { window: '24–12 hours', penalty_percent: 25 },
        { window: '12–6 hours', penalty_percent: 50 },
        { window: 'Within 6 hours / No Show', penalty_percent: 100 },
    ];

    document.querySelectorAll('[data-slab-builder]').forEach(function (builder) {
        const rowsContainer = builder.querySelector('[data-slab-rows]');
        const emptyHint = builder.querySelector('[data-empty-slabs]');

        function reindexRows() {
            const rows = rowsContainer.querySelectorAll('[data-slab-row]');
            rows.forEach(function (row, index) {
                const winInput = row.querySelector('input[name*="[window]"]');
                const pctInput = row.querySelector('input[name*="[penalty_percent]"]');
                if (winInput) winInput.name = `cancellation_slabs[${index}][window]`;
                if (pctInput) pctInput.name = `cancellation_slabs[${index}][penalty_percent]`;
            });
            if (emptyHint) {
                emptyHint.style.display = rows.length === 0 ? '' : 'none';
            }
        }

        function appendRow(winVal = '', pctVal = '') {
            const index = rowsContainer.querySelectorAll('[data-slab-row]').length;
            const row = document.createElement('div');
            row.setAttribute('data-slab-row', '');
            row.style.cssText = 'display: grid; grid-template-columns: minmax(0, 2fr) minmax(120px, 1fr) auto; gap: 10px; align-items: center;';
            row.innerHTML = `
                <input name="cancellation_slabs[${index}][window]" placeholder="e.g. 48–24 hours before departure" aria-label="Cancellation window">
                <div style="display: flex; align-items: center; gap: 6px;">
                    <input name="cancellation_slabs[${index}][penalty_percent]" type="number" step="0.01" min="0" max="100" placeholder="10" aria-label="Penalty percentage">
                    <span class="muted" style="font-weight: 600;">%</span>
                </div>
                <button type="button" class="button button-danger button-sm" data-remove-slab aria-label="Remove tier">Remove</button>
            `;
            row.querySelector('input[name*="[window]"]').value = winVal;
            row.querySelector('input[name*="[penalty_percent]"]').value = pctVal;
            rowsContainer.appendChild(row);
            reindexRows();
        }

        builder.addEventListener('click', function (event) {
            if (event.target.closest('[data-add-slab]')) {
                appendRow();
            } else if (event.target.closest('[data-load-standard-slabs]')) {
                rowsContainer.innerHTML = '';
                standardSlabs.forEach(function (item) {
                    appendRow(item.window, item.penalty_percent);
                });
            } else if (event.target.closest('[data-remove-slab]')) {
                event.target.closest('[data-slab-row]').remove();
                reindexRows();
            }
        });
    });
});
</script>
@endonce
