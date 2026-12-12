@php
    $targetAircraft = $aircraft ?? new \App\Models\Aircraft;
    $defaultsOperator = $operator ?? null;
    $idPrefix = $prefix ?? 'aircraft-pricing';
    $hourlyVal = old('hourly_price', $targetAircraft->hourly_price);
    $fuelVal = old('fuel_surcharge_per_hour', $targetAircraft->fuel_surcharge_per_hour);
    $minHoursVal = old('minimum_hours', $targetAircraft->exists ? $targetAircraft->minimum_hours : ($defaultsOperator?->default_minimum_hours ?? 1));
    $crewHaltVal = old('crew_halt_charge', $targetAircraft->exists ? $targetAircraft->crew_halt_charge : $defaultsOperator?->default_crew_halt_charge);
    $nightHaltVal = old('night_halt_charge', $targetAircraft->exists ? $targetAircraft->night_halt_charge : $defaultsOperator?->default_night_halt_charge);
    $minBaggageVal = old('min_baggage_allowance_kg', $targetAircraft->exists ? $targetAircraft->min_baggage_allowance_kg : $defaultsOperator?->default_baggage_allowance_kg);
    $maxWeightVal = old('maximum_passenger_weight_kg', $targetAircraft->maximum_passenger_weight_kg);
    $maxBaggageVal = old('maximum_baggage_kg', $targetAircraft->maximum_baggage_kg);
    $notesVal = old('pricing_notes', $targetAircraft->pricing_notes);
@endphp

<div data-pricing-calculator>
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px;">
        <span class="muted" style="font-size: 12.5px;">Set charter rate, minimum billing hours, baggage allowance, capacity weights, and halt charges.</span>
        <span class="badge badge-info" data-effective-rate-badge style="font-size: 12.5px;">
            Effective Rate: INR <span data-effective-rate-value>{{ number_format((float) ($hourlyVal ?? 0) + (float) ($fuelVal ?? 0), 2) }}</span> / hr
        </span>
    </div>

    <div class="form-grid">
        <div>
            <label for="{{ $idPrefix }}-hourly-price">Base Hourly Rate (INR ₹)</label>
            <input id="{{ $idPrefix }}-hourly-price" name="hourly_price" type="number" step="0.01" min="0" value="{{ $hourlyVal }}" placeholder="e.g. 575000" data-base-rate>
        </div>
        <div>
            <label for="{{ $idPrefix }}-fuel-surcharge">Fuel Surcharge / Hour (INR ₹)</label>
            <input id="{{ $idPrefix }}-fuel-surcharge" name="fuel_surcharge_per_hour" type="number" step="0.01" min="0" value="{{ $fuelVal }}" placeholder="e.g. 50000" data-fuel-rate>
        </div>
        <div>
            <label for="{{ $idPrefix }}-minimum-hours">Minimum Billing Hours / Day</label>
            <input id="{{ $idPrefix }}-minimum-hours" name="minimum_hours" type="number" step="0.5" min="0" max="1000" value="{{ $minHoursVal }}" placeholder="e.g. 2">
        </div>
        <div>
            <label for="{{ $idPrefix }}-min-baggage">Minimum Baggage Allowance (kg / pax)</label>
            <input id="{{ $idPrefix }}-min-baggage" name="min_baggage_allowance_kg" type="number" step="0.5" min="0" max="1000" value="{{ $minBaggageVal }}" placeholder="e.g. 15">
        </div>
        <div>
            <label for="{{ $idPrefix }}-max-weight">Max Combined Passenger Weight (kg)</label>
            <input id="{{ $idPrefix }}-max-weight" name="maximum_passenger_weight_kg" type="number" step="0.01" min="1" max="10000" value="{{ $maxWeightVal }}" placeholder="e.g. 540">
        </div>
        <div>
            <label for="{{ $idPrefix }}-max-baggage">Max Total Baggage Limit (kg)</label>
            <input id="{{ $idPrefix }}-max-baggage" name="maximum_baggage_kg" type="number" step="0.01" min="0" max="10000" value="{{ $maxBaggageVal }}" placeholder="e.g. 90">
        </div>
        <div>
            <label for="{{ $idPrefix }}-crew-halt">Crew Halt Charge (INR ₹)</label>
            <input id="{{ $idPrefix }}-crew-halt" name="crew_halt_charge" type="number" step="0.01" min="0" value="{{ $crewHaltVal }}" placeholder="e.g. 55000">
        </div>
        <div>
            <label for="{{ $idPrefix }}-night-halt">Night Halt Charge (INR ₹)</label>
            <input id="{{ $idPrefix }}-night-halt" name="night_halt_charge" type="number" step="0.01" min="0" value="{{ $nightHaltVal }}" placeholder="e.g. 75000">
        </div>
        <div class="full-width">
            <label for="{{ $idPrefix }}-pricing-notes">Pricing &amp; Airport Charges Notes</label>
            <textarea id="{{ $idPrefix }}-pricing-notes" name="pricing_notes" rows="2" placeholder="e.g. Airport handling, landing, parking and watch extension charges are applicable as per the airport.">{{ $notesVal }}</textarea>
        </div>
    </div>
</div>

@once
<script>
document.addEventListener('input', function (event) {
    const container = event.target.closest('[data-pricing-calculator]');
    if (! container) return;
    const baseInput = container.querySelector('[data-base-rate]');
    const fuelInput = container.querySelector('[data-fuel-rate]');
    const output = container.querySelector('[data-effective-rate-value]');
    if (! output) return;
    const base = parseFloat(baseInput?.value || '0') || 0;
    const fuel = parseFloat(fuelInput?.value || '0') || 0;
    output.textContent = (base + fuel).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
});
</script>
@endonce
