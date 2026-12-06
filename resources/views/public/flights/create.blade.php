@extends('public.flights.layout')
@section('title', 'Plan your helicopter journey')
@section('content')
<p class="eyebrow">Your journey, thoughtfully arranged</p>
<h1>Start with a route.<br>We’ll take care of the details.</h1>
<p class="muted">Get an air-distance estimate, then receive an operator-reviewed quotation. Payment comes after approval.</p>
<div class="steps"><span class="current">01 · Journey & estimate</span><span>02 · Operator approval</span><span>03 · Secure payment</span><span>04 · Operational confirmation</span></div>
@if($aircraft->isEmpty())<div class="notice">Online estimates are being configured. Please contact the charter team for availability and a quotation.</div>@endif
<form method="POST" action="{{ route('flights.store') }}" id="journey-form">
@csrf
<section class="card">
<p class="eyebrow">01 · Choose your flight</p>
<div class="grid">
<div><label for="category">Start with</label><select id="category"><option value="service">Service type</option><option value="helicopter">Helicopter type</option></select></div>
<div><label for="helicopter-type">Helicopter type</label><select id="helicopter-type"><option value="">All suitable types</option>@foreach($aircraft->pluck('type')->unique('id') as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach</select></div>
<div id="service-field"><label for="aviation_service_id">Service</label><select name="aviation_service_id" id="aviation_service_id" required><option value="">Choose a service</option>@foreach($services as $service)<option value="{{ $service->id }}" @selected(old('aviation_service_id', $quotation?->aviation_service_id) == $service->id)>{{ $service->name }}</option>@endforeach</select></div>
<div><label for="aircraft_id">Available helicopter</label><select name="aircraft_id" id="aircraft_id" required><option value="">Choose a helicopter</option>@foreach($aircraft as $helicopter)<option value="{{ $helicopter->id }}" data-services="{{ $helicopter->services->pluck('id')->implode(',') }}" data-type="{{ $helicopter->aircraft_type_id }}" data-description="{{ $helicopter->description }}" data-image="{{ $helicopter->images[0] ?? '' }}" data-limits="{{ $helicopter->passenger_capacity }} passengers · {{ $helicopter->maximum_passenger_weight_kg }} kg passenger weight · {{ $helicopter->maximum_baggage_kg }} kg baggage · INR {{ number_format($helicopter->hourly_price, 2) }} / flying hour" @selected(old('aircraft_id', $quotation?->aircraft_id) == $helicopter->id)>{{ $helicopter->type->name }} · {{ $helicopter->registration_number }} · {{ $helicopter->passenger_capacity }} seats</option>@endforeach</select></div>
</div>
<div class="aircraft-preview" id="aircraft-preview" hidden><img id="aircraft-image" alt="Selected helicopter" hidden><div><p id="aircraft-limits"></p><p id="aircraft-description" class="muted"></p></div></div>
</section>
<section class="card">
<p class="eyebrow">02 · Journey details</p>
<div class="grid">
@foreach(['pickup' => 'Pick-up location', 'dropoff' => 'Drop-off location'] as $key => $label)
<div><label for="{{ $key }}-search">{{ $label }}</label><input id="{{ $key }}-search" data-helipad-search data-target-id="{{ $key }}_id" data-locations-only="true" data-strict="true" placeholder="Search helipad, airport, city or ICAO code" autocomplete="off" required value="{{ $locations->firstWhere('id', old($key.'_id', $quotation?->{$key}['location_id'] ?? null))?->name }}"><input type="hidden" id="{{ $key }}_id" name="{{ $key }}_id" value="{{ old($key.'_id', $quotation?->{$key}['location_id'] ?? '') }}"></div>
@endforeach
<datalist id="location-options">@foreach($locations as $location)<option value="{{ $location->name }}" data-id="{{ $location->id }}">{{ $location->city }} · {{ $location->location_type->value }}</option>@endforeach</datalist>
<div><label for="trip_type">Trip type</label><select name="trip_type" id="trip_type"><option value="one-way" @selected(old('trip_type', $quotation?->trip_type) === 'one-way')>One-way</option><option value="round-trip" @selected(old('trip_type', $quotation?->trip_type) === 'round-trip')>Round trip</option></select></div>
<div><label for="departure_date">Travel date</label><input id="departure_date" name="departure_date" type="date" min="{{ now()->toDateString() }}" required value="{{ old('departure_date', $quotation?->departure_at?->toDateString() ?? request('departure_date')) }}"></div>
<div><label for="departure_time">Preferred departure time</label><input id="departure_time" name="departure_time" type="time" required value="{{ old('departure_time', $quotation?->departure_at?->format('H:i')) }}"></div>
<div id="return-field"><label for="return_at">Return departure date & time</label><input id="return_at" name="return_at" type="datetime-local" value="{{ old('return_at', $quotation?->return_at?->format('Y-m-d\TH:i')) }}"></div>
<div><label for="passengers">Number of passengers</label><input id="passengers" name="passengers" type="number" min="1" max="30" required value="{{ old('passengers', $quotation?->passengers ?? request('passengers', 1)) }}"></div>
<div><label for="passenger_weight_kg">Approximate combined passenger weight (kg)</label><input id="passenger_weight_kg" name="passenger_weight_kg" type="number" min="1" step="0.01" required value="{{ old('passenger_weight_kg', $quotation?->passenger_weight_kg) }}"><p class="small muted">Needed to check the helicopter’s weight limit.</p></div>
<div><label for="baggage_kg">Approximate total baggage weight (kg)</label><input id="baggage_kg" name="baggage_kg" type="number" min="0" step="0.01" required value="{{ old('baggage_kg', $quotation?->baggage_kg ?? 0) }}"></div>
</div>
<p class="notice">Distances are calculated directly between coordinates, not along roads. A non-airport location requires site inspection and operator and authority approval before landing can be confirmed.</p>
</section>
<section class="card"><p class="eyebrow">03 · Where we can reach you</p><div class="grid">
@foreach(['customer_name' => ['Full name', 'text'], 'mobile' => ['Mobile number', 'tel'], 'email' => ['Email address', 'email']] as $key => [$label, $type])
<div><label for="{{ $key }}">{{ $label }}</label><input id="{{ $key }}" name="{{ $key }}" type="{{ $type }}" required value="{{ old($key, $quotation?->{$key}) }}"></div>
@endforeach
</div><button @disabled($aircraft->isEmpty())>Calculate estimated quotation →</button><p class="small muted">No payment is collected at this stage.</p></section>
</form>
@endsection
@section('scripts')
<script>
const service = document.getElementById('aviation_service_id'), type = document.getElementById('helicopter-type'), aircraft = document.getElementById('aircraft_id');
function filterAircraft() {
    for (const option of aircraft.options) {
        if (!option.value) continue;
        const match = (!service.value || option.dataset.services.split(',').includes(service.value)) && (!type.value || option.dataset.type === type.value);
        option.hidden = !match; option.disabled = !match;
        if (!match && option.selected) aircraft.value = '';
    }
    preview();
}
function preview() {
    const selected = aircraft.selectedOptions[0];
    document.getElementById('aircraft-preview').hidden = !aircraft.value;
    document.getElementById('aircraft-limits').textContent = selected?.dataset.limits || '';
    document.getElementById('aircraft-description').textContent = selected?.dataset.description || '';
    const img = document.getElementById('aircraft-image'); img.hidden = !selected?.dataset.image;
    if (selected?.dataset.image) img.src = selected.dataset.image;
}
service.addEventListener('change', filterAircraft); type.addEventListener('change', filterAircraft); aircraft.addEventListener('change', preview);
document.getElementById('category').addEventListener('change', event => { (event.target.value === 'helicopter' ? type : service).focus(); });
for (const key of ['pickup','dropoff']) {
    const input = document.getElementById(key + '-search');
    input.addEventListener('input', () => {
        const options = [...document.getElementById('location-options').options].filter(o => o.value === input.value);
        document.getElementById(key + '_id').value = options.length === 1 ? options[0].dataset.id : '';
        input.setCustomValidity(options.length === 1 ? '' : 'Please choose a listed location.');
    });
}
function trip() { const round = document.getElementById('trip_type').value === 'round-trip'; document.getElementById('return-field').hidden = !round; document.getElementById('return_at').required = round; }
document.getElementById('trip_type').addEventListener('change', trip); trip(); filterAircraft();
</script>
@include('partials.helipad-autocomplete')
@endsection
