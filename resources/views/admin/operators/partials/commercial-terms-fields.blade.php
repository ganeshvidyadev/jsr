@php
    $builderId = $builderId ?? 'cancellation-slabs-builder';
@endphp

<div class="form-grid" style="margin-bottom: 20px;">
    <div>
        <label for="{{ $builderId }}-quotation-validity">Quotation Validity (Days)</label>
        <input id="{{ $builderId }}-quotation-validity" name="quotation_validity_days" type="number" min="1" max="365" value="{{ old('quotation_validity_days', $operator->quotation_validity_days) }}" placeholder="e.g. 6">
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
        <textarea id="{{ $builderId }}-payment-terms" name="payment_terms" rows="3" placeholder="e.g. 100% advance payment required at the time of booking. Payment in favour of JSR Aviation Private Limited.">{{ old('payment_terms', $operator->payment_terms) }}</textarea>
    </div>
</div>

@include('admin.partials.cancellation-slabs-builder', [
    'model' => $operator,
    'builderId' => $builderId,
])
