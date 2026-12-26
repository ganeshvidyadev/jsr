@extends('public.flights.layout')
@section('title', 'Plan your helicopter journey')
@section('meta_description', 'Calculate an instant air-distance helicopter charter quotation in India. Select airports, helipads, or custom coordinates with DGCA-approved NSOP operators via JSR Aviation.')
@section('meta_keywords', 'helicopter quotation calculator India, instant helicopter charter estimate, book helicopter online India, JSR Aviation')
@section('canonical', route('flights.create'))
@section('robots', 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1')
@section('schema', json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Instant Helicopter Quotation', 'item' => route('flights.create')],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE))
@section('content')
<style>
.wizard-steps{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:24px 0 8px;padding:0;list-style:none;counter-reset:step}
.wizard-steps li{display:flex;align-items:center;gap:10px;padding:12px 14px;border-radius:10px;background:#f1f5f9;color:var(--text-muted);font-size:13.5px;font-weight:600}
.wizard-steps li span{flex:0 0 28px;height:28px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:#e2e8f0;color:#475569;font-size:13px}
.wizard-steps li.is-current{background:#e0e7ff;color:#1e40af}
.wizard-steps li.is-current span{background:#1e40af;color:#fff}
.wizard-steps li.is-done{color:#166534;background:#f0fdf4}
.wizard-steps li.is-done span{background:#16a34a;color:#fff}
.stop-list{display:grid;gap:12px;margin:0 0 14px;padding:0;list-style:none}
.stop-row{display:grid;grid-template-columns:32px 1fr auto;gap:12px;align-items:start;padding:14px;border:1px solid var(--border-subtle);border-radius:12px;background:#fbfdff}
.stop-index{width:32px;height:32px;border-radius:50%;background:#0f172a;color:#fff;font-weight:700;display:flex;align-items:center;justify-content:center;margin-top:24px}
.stop-field{position:relative}
.stop-meta{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:6px;font-size:12.5px;color:var(--text-muted)}
.stop-badge{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11.5px;font-weight:700}
.stop-badge.airport{background:#e0f2fe;color:#075985}.stop-badge.helipad{background:#dcfce7;color:#166534}.stop-badge.site{background:#fef3c7;color:#92400e}.stop-badge.pending{background:#fee2e2;color:#991b1b}
.stop-tools{display:flex;gap:6px;margin-top:24px}
.icon-button{padding:8px 10px;line-height:1;background:#fff;color:#334155;border:1px solid var(--border-subtle);border-radius:8px;font-size:14px}
.icon-button:hover{background:#f1f5f9;color:#0f172a}
.icon-button:disabled{opacity:.35}
.suggestions{position:absolute;z-index:30;left:0;right:0;top:calc(100% + 4px);background:#fff;border:1px solid var(--border-subtle);border-radius:10px;box-shadow:0 12px 32px rgba(15,23,42,.14);max-height:340px;overflow:auto}
.suggestions h4{margin:0;padding:8px 14px;font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:var(--text-muted);background:#f8fafc;border-bottom:1px solid var(--border-subtle)}
.suggestion{display:flex;justify-content:space-between;gap:12px;width:100%;text-align:left;background:#fff;color:var(--text-main);border:0;border-bottom:1px solid #f1f5f9;border-radius:0;padding:10px 14px;font-weight:500}
.suggestion:hover,.suggestion.is-active{background:#eff6ff;color:var(--text-main)}
.suggestion small{display:block;color:var(--text-muted);font-weight:400}
.suggestion-empty{padding:12px 14px;font-size:13px;color:var(--text-muted)}
.permission-note{padding:12px 16px;border-radius:10px;background:#fffbeb;border:1px solid #fcd34d;color:#92400e;font-weight:600;font-size:14px;margin:14px 0 0}
.type-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,230px),1fr));gap:14px;margin-top:16px}
.type-card{position:relative;display:block;padding:18px;border:2px solid var(--border-subtle);border-radius:12px;background:#fff;cursor:pointer;transition:border-color .15s,box-shadow .15s}
.type-card:hover{border-color:#93c5fd}
.type-card input{position:absolute;opacity:0;pointer-events:none}
.type-card.is-selected{border-color:var(--brand-primary);box-shadow:0 0 0 3px rgba(37,99,235,.15)}
.type-card h3{margin:0 0 6px;font-size:17px}
.type-card .price{font-size:20px;font-weight:800;color:var(--brand-primary);margin-top:10px}
.type-card .suggested{position:absolute;top:12px;right:12px;background:#16a34a;color:#fff;font-size:11px;font-weight:700;padding:3px 8px;border-radius:999px}
.type-specs{display:flex;gap:12px;font-size:13px;color:var(--text-sub)}
.wizard-nav{display:flex;justify-content:space-between;gap:12px;margin-top:24px;flex-wrap:wrap}
.summary-list{display:grid;gap:6px;font-size:14px;margin:0}
.summary-list dt{color:var(--text-muted);font-size:12px;text-transform:uppercase;letter-spacing:.05em;font-weight:600;margin-top:8px}
.summary-list dd{margin:0;font-weight:600}
.field-error{color:#b91c1c;font-size:13px;margin-top:6px}
@media(max-width:680px){.wizard-steps li{font-size:0;justify-content:center}.wizard-steps li span{font-size:13px}.stop-row{grid-template-columns:1fr}.stop-index,.stop-tools{margin-top:0}.wizard-nav{flex-direction:column}.wizard-nav button{width:100%}}
</style>

<p class="eyebrow">Helicopter quotation</p>
<h1>Plan your journey.<br>We’ll find the right helicopter.</h1>
<p class="muted">Add every place you want to fly to, then pick from the helicopter types that can fly your route for your group. Payment comes only after an operator approves the final quotation. Indicative estimate only. Final quotation is subject to operator confirmation, aircraft availability, route, positioning and applicable charges.</p>

@if(!empty($selectedPackage))
    <div class="notice" role="status">
        <strong>Selected package:</strong> {{ $selectedPackage->name }} — route and service preferences have been carried into this planner. You can customize your exact helipads, date, and passengers below, or <a href="{{ route('packages.show', $selectedPackage->slug) }}" style="text-decoration: underline;">return to package details</a>.
    </div>
@endif

<ol class="wizard-steps" aria-label="Quotation steps">
    <li data-step-indicator="1"><span>1</span> Journey details</li>
    <li data-step-indicator="2"><span>2</span> Choose your flight</li>
    <li data-step-indicator="3"><span>3</span> Your details</li>
</ol>

<form method="POST" action="{{ route('flights.store') }}" id="journey-form" novalidate>
@csrf

{{-- Step 1: Journey details --}}
<section class="card" data-step="1">
    <p class="eyebrow">Step 1 · Journey details</p>
    <h2>Where do you want to fly?</h2>
    <p class="small muted" style="margin-top:-6px">Search our airports and helipads first. If your place is not listed (a farmhouse, venue or field), pick it from Google search.</p>

    <ol class="stop-list" id="stop-list" aria-live="polite"></ol>
    <button type="button" class="secondary" id="add-stop">+ Add another location</button>
    <p class="permission-note" id="permission-note" hidden>{{ \App\Services\FlightEstimateService::PERMISSION_EXCLUDED_NOTE }}</p>

    <div class="grid" style="margin-top:24px">
        <div><label for="trip_type">Trip type</label>
            <select name="trip_type" id="trip_type">
                <option value="one-way" @selected(old('trip_type', $quotation?->trip_type) === 'one-way')>One-way / multi-stop</option>
                <option value="round-trip" @selected(old('trip_type', $quotation?->trip_type) === 'round-trip')>Round trip (return to first location)</option>
            </select>
        </div>
        <div><label for="passengers">Number of passengers</label><input id="passengers" name="passengers" type="number" min="1" max="30" required value="{{ old('passengers', $quotation?->passengers ?? request('passengers', 1)) }}"></div>
        <div><label for="departure_date">Travel date</label><input id="departure_date" name="departure_date" type="date" min="{{ now()->toDateString() }}" required value="{{ old('departure_date', $quotation?->departure_at?->toDateString() ?? request('departure_date')) }}"></div>
        <div><label for="departure_time">Preferred departure time (IST)</label><input id="departure_time" name="departure_time" type="time" required value="{{ old('departure_time', $quotation?->departure_at?->format('H:i') ?? '09:00') }}"></div>
        <div id="return-field" hidden><label for="return_at">Return departure date & time (IST)</label><input id="return_at" name="return_at" type="datetime-local" value="{{ old('return_at', $quotation?->return_at?->format('Y-m-d\TH:i')) }}"></div>
        <div><label for="passenger_weight_kg">Approximate combined passenger weight (kg)</label><input id="passenger_weight_kg" name="passenger_weight_kg" type="number" min="1" step="0.01" required value="{{ old('passenger_weight_kg', $quotation?->passenger_weight_kg) }}"><p class="small muted">Needed to check the helicopter’s weight limit.</p></div>
        <div><label for="baggage_kg">Approximate total baggage weight (kg)</label><input id="baggage_kg" name="baggage_kg" type="number" min="0" step="0.01" required value="{{ old('baggage_kg', $quotation?->baggage_kg ?? 0) }}"></div>
    </div>
    <p class="notice">Distances are measured in a straight line between locations, not along roads. Landing at a place that is not an airport or approved helipad needs a site inspection and operator and authority approval.</p>
    <p class="field-error" id="step1-error" role="alert" hidden></p>
    <div class="wizard-nav"><span></span><button type="button" data-next="2">Continue: choose your flight →</button></div>
</section>

{{-- Step 2: Choose your flight --}}
<section class="card" data-step="2" hidden>
    <p class="eyebrow">Step 2 · Choose your flight</p>
    <h2>Service and helicopter type</h2>
    <div class="grid">
        <div class="wide"><label for="aviation_service_id">Service</label>
            <select name="aviation_service_id" id="aviation_service_id" required>
                <option value="">Choose a service</option>
                @foreach($services as $service)
                    <option value="{{ $service->id }}" @selected(($preferredServiceId ?? null) == $service->id)>{{ $service->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <p class="small muted" id="types-intro" style="margin-top:18px">We picked the smallest helicopter type that seats your group and can fly every leg. You can choose a larger type.</p>
    <div id="base-location-notice" class="permission-note" role="status" hidden style="margin-bottom: 12px;"></div>
    <div id="types-status" class="notice" role="status" hidden></div>
    <div class="type-grid" id="type-grid" role="radiogroup" aria-label="Helicopter type"></div>
    <div id="selected-type-terms" class="notice" hidden style="margin-top: 16px; background: #f8fafc; border-left-color: var(--brand-primary);"></div>
    <div id="indicative-price-alert" role="alert" style="margin-top: 14px; padding: 12px 16px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-weight: 600; font-size: 13.5px;">
        Indicative price only. Final quote after operator confirmation. Subject to aircraft availability, route, positioning, applicable taxes (GST), landing/parking charges and local permission fees where applicable.
    </div>
    <p class="field-error" id="step2-error" role="alert" hidden></p>
    <div class="wizard-nav"><button type="button" class="secondary" data-back="1">← Back</button><button type="button" data-next="3">Continue: your details →</button></div>
</section>

{{-- Step 3: Contact --}}
<section class="card" data-step="3" hidden>
    <p class="eyebrow">Step 3 · Your details</p>
    <h2>Where can we reach you?</h2>
    <div class="grid">
        @foreach(['customer_name' => ['Full name', 'text', 'name'], 'mobile' => ['Mobile number', 'tel', 'tel'], 'email' => ['Email address', 'email', 'email']] as $key => [$label, $type, $autocomplete])
            <div><label for="{{ $key }}">{{ $label }}</label><input id="{{ $key }}" name="{{ $key }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" required value="{{ old($key, $quotation?->{$key} ?? auth()->user()?->{$key === 'customer_name' ? 'name' : $key}) }}"></div>
        @endforeach
        <div class="wide">
            <div class="preserve" id="journey-summary" style="white-space:normal"></div>
        </div>
    </div>
    <p class="field-error" id="step3-error" role="alert" hidden></p>
    <div class="wizard-nav"><button type="button" class="secondary" data-back="2">← Back</button><button type="submit" id="submit-quote">Calculate estimated quotation</button></div>
</section>
</form>

<template id="stop-template">
    <li class="stop-row">
        <div class="stop-index" data-role="index">1</div>
        <div class="stop-field">
            <label data-role="label">Location</label>
            <input type="text" data-role="search" autocomplete="off" placeholder="Search airport, helipad, city or any place">
            <input type="hidden" data-field="location_id">
            <input type="hidden" data-field="name">
            <input type="hidden" data-field="place_id">
            <input type="hidden" data-field="formatted_address">
            <input type="hidden" data-field="latitude">
            <input type="hidden" data-field="longitude">
            <input type="hidden" data-field="city">
            <input type="hidden" data-field="state">
            <input type="hidden" data-field="country">
            <div class="stop-meta" data-role="meta"></div>
            <div class="suggestions" data-role="suggestions" hidden role="listbox"></div>
        </div>
        <div class="stop-tools">
            <button type="button" class="icon-button" data-action="up" title="Move up" aria-label="Move up">↑</button>
            <button type="button" class="icon-button" data-action="down" title="Move down" aria-label="Move down">↓</button>
            <button type="button" class="icon-button" data-action="remove" title="Remove" aria-label="Remove location">✕</button>
        </div>
    </li>
</template>
@endsection

@section('scripts')
@php
    $wizardConfig = [
        'searchUrl' => route('locations.search'),
        'typesUrl' => route('flights.available-types'),
        'googleKey' => $googleMapsKey,
        'stops' => array_values($stops),
        'preferredTypeId' => $preferredTypeId ? (int) $preferredTypeId : null,
        'oldTypeId' => old('aircraft_type_id') ? (int) old('aircraft_type_id') : null,
        'startOnStep' => $errors->hasAny(['customer_name', 'mobile', 'email']) ? 3 : ($errors->hasAny(['aircraft_type_id', 'aviation_service_id']) ? 2 : 1),
    ];
@endphp
<script>
(() => {
    const form = document.getElementById('journey-form');
    const stopList = document.getElementById('stop-list');
    const template = document.getElementById('stop-template');
    const config = @json($wizardConfig);
    const { searchUrl, typesUrl, googleKey, preferredTypeId, oldTypeId, startOnStep } = config;
    const initialStops = config.stops;
    const MAX_STOPS = 10;
    let typesStale = true;
    const fields = ['location_id', 'name', 'place_id', 'formatted_address', 'latitude', 'longitude', 'city', 'state', 'country'];
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
    const money = (value) => Number(value).toLocaleString('en-IN', {maximumFractionDigits: 0});

    /* ---------- Google Places (new API) ---------- */
    let placesReady = null;
    const loadPlaces = () => {
        if (!googleKey) return Promise.resolve(false);
        if (placesReady) return placesReady;
        placesReady = new Promise((resolve) => {
            window.__jsrPlacesLoaded = () => resolve(true);
            const script = document.createElement('script');
            script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(googleKey)}&libraries=places&loading=async&callback=__jsrPlacesLoaded`;
            script.async = true;
            script.onerror = () => resolve(false);
            document.head.appendChild(script);
        });
        return placesReady;
    };
    let placesSession = null;
    const googleSuggestions = async (query) => {
        if (query.trim().length < 3 || !(await loadPlaces()) || !window.google?.maps?.places?.AutocompleteSuggestion) return [];
        placesSession ??= new google.maps.places.AutocompleteSessionToken();
        try {
            const { suggestions } = await google.maps.places.AutocompleteSuggestion.fetchAutocompleteSuggestions({ input: query, includedRegionCodes: ['in'], sessionToken: placesSession });
            return suggestions.filter((s) => s.placePrediction).slice(0, 6).map((s) => ({ prediction: s.placePrediction, title: s.placePrediction.mainText?.text ?? s.placePrediction.text.text, subtitle: s.placePrediction.secondaryText?.text ?? '' }));
        } catch (error) {
            return [];
        }
    };
    const resolveGooglePlace = async (prediction) => {
        const place = prediction.toPlace();
        await place.fetchFields({ fields: ['displayName', 'formattedAddress', 'location', 'addressComponents'] });
        placesSession = null;
        const component = (type) => place.addressComponents?.find((c) => c.types.includes(type))?.longText ?? '';
        return {
            location_id: '', name: place.displayName ?? prediction.text.text, place_id: place.id, formatted_address: place.formattedAddress ?? '',
            latitude: place.location?.lat(), longitude: place.location?.lng(),
            city: component('locality') || component('administrative_area_level_3') || component('administrative_area_level_2'),
            state: component('administrative_area_level_1'), country: component('country') || 'India', source: 'google', landing_site: false,
        };
    };

    /* ---------- Stops ---------- */
    const rows = () => [...stopList.querySelectorAll('.stop-row')];
    const stopState = (row) => JSON.parse(row.dataset.stop || '{}');
    const isResolved = (stop) => Boolean(stop.location_id) || (stop.latitude !== undefined && stop.latitude !== '' && stop.latitude !== null && stop.name);

    const renderMeta = (row) => {
        const stop = stopState(row);
        const meta = row.querySelector('[data-role="meta"]');
        if (!row.querySelector('[data-role="search"]').value.trim()) { meta.innerHTML = ''; return; }
        if (!isResolved(stop)) { meta.innerHTML = '<span class="stop-badge pending">Choose from the list</span>'; return; }
        let badge;
        if (stop.source === 'google') badge = '<span class="stop-badge site">Google location · not a helipad</span>';
        else if (stop.landing_site === false) badge = '<span class="stop-badge site">Helipad · permission needed</span>';
        else badge = stop.source === 'airport' ? '<span class="stop-badge airport">Airport</span>' : '<span class="stop-badge helipad">Helipad</span>';
        meta.innerHTML = badge + (stop.formatted_address && stop.formatted_address !== stop.name ? `<span>${escapeHtml(stop.formatted_address)}</span>` : '');
    };

    const writeStop = (row, stop) => {
        row.dataset.stop = JSON.stringify(stop);
        fields.forEach((field) => { row.querySelector(`[data-field="${field}"]`).value = stop[field] ?? ''; });
        row.querySelector('[data-role="search"]').value = stop.name ?? '';
        renderMeta(row);
        refresh();
    };

    const refresh = () => {
        const list = rows();
        list.forEach((row, index) => {
            row.querySelector('[data-role="index"]').textContent = index + 1;
            const label = index === 0 ? 'Departure location' : (index === list.length - 1 ? 'Final destination' : `Stop ${index}`);
            row.querySelector('[data-role="label"]').textContent = label;
            const search = row.querySelector('[data-role="search"]');
            search.id = `stop-${index}`;
            row.querySelector('[data-role="label"]').setAttribute('for', search.id);
            fields.forEach((field) => { row.querySelector(`[data-field="${field}"]`).name = `stops[${index}][${field}]`; });
            row.querySelector('[data-action="up"]').disabled = index === 0;
            row.querySelector('[data-action="down"]').disabled = index === list.length - 1;
            row.querySelector('[data-action="remove"]').disabled = list.length <= 2;
        });
        document.getElementById('add-stop').disabled = list.length >= MAX_STOPS;
        const needsPermission = list.some((row) => { const s = stopState(row); return isResolved(s) && (s.source === 'google' || s.landing_site === false); });
        document.getElementById('permission-note').hidden = !needsPermission;
        typesStale = true;
    };

    const addStop = (stop = {}, before = null) => {
        const row = template.content.firstElementChild.cloneNode(true);
        stopList.insertBefore(row, before);
        bindStop(row);
        writeStop(row, stop);
        return row;
    };

    const bindStop = (row) => {
        const input = row.querySelector('[data-role="search"]');
        const box = row.querySelector('[data-role="suggestions"]');
        let items = [];
        let active = -1;
        let timer = null;
        let token = 0;

        const close = () => { box.hidden = true; active = -1; };
        const choose = async (item) => {
            close();
            if (item.kind === 'google') {
                input.value = item.title;
                try { writeStop(row, await resolveGooglePlace(item.prediction)); }
                catch (error) { writeStop(row, { name: item.title }); }
            } else {
                writeStop(row, { location_id: item.id, name: item.name, formatted_address: item.value, source: item.badge === 'Airport' ? 'airport' : 'helipad', landing_site: item.landing_site });
            }
        };
        const render = (local, google, query) => {
            items = [...local.map((i) => ({...i, kind: 'location'})), ...google.map((g) => ({...g, kind: 'google'}))];
            let html = '';
            if (local.length) {
                html += '<h4>Airports & helipads</h4>' + local.map((item, i) => `<button type="button" class="suggestion" data-index="${i}" role="option"><span>${escapeHtml(item.name)}<small>${escapeHtml(item.subtitle)}${item.code ? ' · ' + escapeHtml(item.code) : ''}</small></span><span class="stop-badge ${item.badge === 'Airport' ? 'airport' : (item.landing_site ? 'helipad' : 'site')}">${escapeHtml(item.badge)}</span></button>`).join('');
            }
            if (google.length) {
                html += '<h4>Search on Google · not a helipad</h4>' + google.map((item, i) => `<button type="button" class="suggestion" data-index="${local.length + i}" role="option"><span>${escapeHtml(item.title)}<small>${escapeHtml(item.subtitle)}</small></span><span class="stop-badge site">Google</span></button>`).join('');
            }
            if (!html) {
                html = `<div class="suggestion-empty">${query.trim().length < 3 ? 'Type at least 3 letters to search.' : (googleKey ? 'No matching place found.' : 'No listed airport or helipad matched. Google search is not configured yet — please contact our team for other locations.')}</div>`;
            }
            box.innerHTML = html;
            box.hidden = false;
        };
        const search = async (query) => {
            const current = ++token;
            const url = new URL(searchUrl, window.location.origin);
            if (query.trim()) url.searchParams.set('q', query.trim());
            const [local, google] = await Promise.all([
                fetch(url, { headers: { Accept: 'application/json' } }).then((r) => r.ok ? r.json() : []).catch(() => []),
                googleSuggestions(query),
            ]);
            if (current !== token) return;
            render(local.filter((i) => i.kind === 'location' && i.has_coordinates !== false), google, query);
        };

        input.addEventListener('focus', () => { if (!isResolved(stopState(row))) search(input.value); });
        input.addEventListener('input', () => {
            writeStopQuiet();
            clearTimeout(timer);
            timer = setTimeout(() => search(input.value), 180);
        });
        const writeStopQuiet = () => {
            row.dataset.stop = JSON.stringify({ name: input.value });
            fields.forEach((field) => { row.querySelector(`[data-field="${field}"]`).value = field === 'name' ? input.value : ''; });
            renderMeta(row);
            refresh();
        };
        input.addEventListener('keydown', (event) => {
            if (box.hidden) return;
            const buttons = box.querySelectorAll('.suggestion');
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                active = event.key === 'ArrowDown' ? Math.min(active + 1, buttons.length - 1) : Math.max(active - 1, 0);
                buttons.forEach((b, i) => b.classList.toggle('is-active', i === active));
            } else if (event.key === 'Enter') {
                event.preventDefault();
                if (active >= 0 && items[active]) choose(items[active]);
            } else if (event.key === 'Escape') { close(); }
        });
        input.addEventListener('blur', () => setTimeout(close, 150));
        box.addEventListener('mousedown', (event) => {
            const button = event.target.closest('.suggestion');
            if (!button) return;
            event.preventDefault();
            choose(items[Number(button.dataset.index)]);
        });
        row.querySelector('[data-action="remove"]').addEventListener('click', () => { if (rows().length > 2) { row.remove(); refresh(); } });
        row.querySelector('[data-action="up"]').addEventListener('click', () => { if (row.previousElementSibling) { stopList.insertBefore(row, row.previousElementSibling); refresh(); } });
        row.querySelector('[data-action="down"]').addEventListener('click', () => { if (row.nextElementSibling) { stopList.insertBefore(row.nextElementSibling, row); refresh(); } });
    };

    document.getElementById('add-stop').addEventListener('click', () => {
        const list = rows();
        const row = addStop({}, list.length >= 2 ? list[list.length - 1] : null);
        row.querySelector('[data-role="search"]').focus();
    });

    (initialStops.length ? initialStops : [{}, {}]).forEach((stop) => addStop({
        ...stop,
        landing_site: stop.landing_site ?? (stop.location_type ? stop.location_type !== 'non-airport' : undefined),
    }));
    while (rows().length < 2) addStop({});

    /* ---------- Trip type ---------- */
    const tripType = document.getElementById('trip_type');
    const toggleReturn = () => {
        const roundTrip = tripType.value === 'round-trip';
        document.getElementById('return-field').hidden = !roundTrip;
        document.getElementById('return_at').required = roundTrip;
        typesStale = true;
    };
    tripType.addEventListener('change', toggleReturn);
    toggleReturn();
    ['departure_date', 'departure_time', 'return_at', 'passengers', 'passenger_weight_kg', 'baggage_kg', 'aviation_service_id'].forEach((id) => {
        document.getElementById(id).addEventListener('change', () => { typesStale = true; if (id === 'aviation_service_id') loadTypes(); });
    });

    /* ---------- Helicopter types ---------- */
    let typesRequest = 0;
    const typeGrid = document.getElementById('type-grid');
    const typesStatus = document.getElementById('types-status');
    const baseNotice = document.getElementById('base-location-notice');
    const selectedTypeTerms = document.getElementById('selected-type-terms');
    let loadedTypes = [];
    const showStatus = (message) => { typesStatus.textContent = message; typesStatus.hidden = !message; };

    const buildTermsHtml = (type) => {
        if (!type) return '';
        const terms = Array.isArray(type.booking_terms) ? type.booking_terms : [];
        const slabs = Array.isArray(type.cancellation_slabs) ? type.cancellation_slabs : [];
        const policy = type.cancellation_policy || '';
        if (!terms.length && !slabs.length && !policy) return '';

        let html = '';
        if (terms.length) {
            html += `<div style="margin-bottom:${slabs.length || policy ? '12px' : '0'};"><strong style="display:block;margin-bottom:6px;color:#0f172a;">Key Booking Terms (${escapeHtml(type.name)})</strong><ul style="margin:0;padding-left:18px;font-size:13.5px;line-height:1.55;color:#334155;">${terms.map((t) => `<li>${escapeHtml(t)}</li>`).join('')}</ul></div>`;
        }
        if (slabs.length || policy) {
            html += `<div><strong style="display:block;margin-bottom:6px;color:#0f172a;">Cancellation Policy</strong>`;
            if (slabs.length) {
                html += `<ul style="margin:0;padding-left:18px;font-size:13.5px;line-height:1.55;color:#334155;">${slabs.map((s) => `<li><strong>${escapeHtml(s.window ?? '')}:</strong> ${Number(s.penalty_percent ?? 0)}%</li>`).join('')}</ul>`;
            }
            if (policy) {
                html += `<p class="small muted" style="margin:6px 0 0;white-space:pre-line;">${escapeHtml(policy)}</p>`;
            }
            html += `</div>`;
        }
        return html;
    };

    const renderSelectedTerms = (selectedId) => {
        const type = loadedTypes.find((t) => Number(t.id) === Number(selectedId));
        const html = buildTermsHtml(type);
        selectedTypeTerms.innerHTML = html;
        selectedTypeTerms.hidden = !html;
    };

    const loadTypes = async () => {
        const service = document.getElementById('aviation_service_id').value;
        typeGrid.innerHTML = '';
        loadedTypes = [];
        selectedTypeTerms.innerHTML = '';
        selectedTypeTerms.hidden = true;
        baseNotice.hidden = true;
        baseNotice.textContent = '';
        if (!service) { showStatus('Choose a service to see the helicopter types that can fly your journey.'); return; }
        showStatus('Finding helicopters that can fly your route…');
        const params = new URLSearchParams();
        ['aviation_service_id', 'trip_type', 'departure_date', 'departure_time', 'passengers', 'passenger_weight_kg', 'baggage_kg'].forEach((id) => params.set(id, document.getElementById(id).value));
        if (tripType.value === 'round-trip') params.set('return_at', document.getElementById('return_at').value);
        rows().forEach((row, index) => {
            const stop = stopState(row);
            ['location_id', 'name', 'latitude', 'longitude', 'place_id', 'city', 'state'].forEach((field) => { if (stop[field] !== undefined && stop[field] !== '' && stop[field] !== null) params.set(`stops[${index}][${field}]`, stop[field]); });
        });
        const current = ++typesRequest;
        try {
            const response = await fetch(`${typesUrl}?${params}`, { headers: { Accept: 'application/json' } });
            const data = await response.json();
            if (current !== typesRequest) return;
            typesStale = false;
            const types = data.types ?? [];
            loadedTypes = types;
            if (!types.length) { showStatus(data.message || 'No helicopter type is available for this journey.'); return; }
            showStatus('');
            if (!data.has_local_base && (data.nearest_bases ?? []).length) {
                const routeCities = (data.route_cities ?? []).join(' / ') || 'your route cities';
                const bases = (data.nearest_bases ?? []).join(', ');
                baseNotice.textContent = `No helicopters in our active fleet are currently based in ${routeCities}. Showing nearest available helicopters based in ${bases} — ferry positioning charges apply from base to your route.`;
                baseNotice.hidden = false;
            }
            const selectedId = [oldTypeId, preferredTypeId].find((id) => id && types.some((t) => t.id === id)) ?? types.find((t) => t.suggested).id;
            typeGrid.innerHTML = types.map((type) => {
                const baseLabel = type.base_city || type.base_name || 'India';
                const baseBadge = type.local_base
                    ? `<span class="stop-badge helipad">Local Base · ${escapeHtml(baseLabel)}</span>`
                    : `<span class="stop-badge site">Base: ${escapeHtml(baseLabel)} · Ferry positioning</span>`;
                const ferryHint = !type.local_base && type.ferry_km
                    ? ` · ${Math.round(Number(type.ferry_km)).toLocaleString('en-IN')} km ferry`
                    : '';
                const minHoursText = type.minimum_hours ? `<span>⏱ Min ${Number(type.minimum_hours)} hrs</span>` : '';
                const minBaggageText = type.min_baggage_allowance_kg ? `<span>🧳 Min ${Number(type.min_baggage_allowance_kg)} kg/pax</span>` : '';
                return `
                <label class="type-card${type.id === selectedId ? ' is-selected' : ''}">
                    <input type="radio" name="aircraft_type_id" value="${type.id}" ${type.id === selectedId ? 'checked' : ''} required>
                    ${type.suggested ? '<span class="suggested">Best fit</span>' : ''}
                    <h3>${escapeHtml(type.name)}</h3>
                    <div class="type-specs" style="flex-wrap:wrap;"><span>👥 Max ${type.seat_capacity} seats</span>${type.max_range_km ? `<span>🛫 ${type.max_range_km} km range</span>` : ''}${minHoursText}${minBaggageText}</div>
                    <div style="margin-top:8px;">${baseBadge}</div>
                    <div class="price">Starting ₹${money(type.hourly_price ?? type.estimate)} / hr</div>
                    <div class="small muted">${type.aircraft_count} helicopter${type.aircraft_count === 1 ? '' : 's'} available${ferryHint}</div>
                </label>`;
            }).join('');
            renderSelectedTerms(selectedId);
            typeGrid.querySelectorAll('input').forEach((radio) => radio.addEventListener('change', () => {
                typeGrid.querySelectorAll('.type-card').forEach((card) => card.classList.toggle('is-selected', card.contains(radio) && radio.checked));
                if (radio.checked) renderSelectedTerms(radio.value);
            }));
        } catch (error) {
            if (current === typesRequest) showStatus('We could not check helicopter availability right now. Please try again.');
        }
    };

    /* ---------- Steps ---------- */
    const showError = (step, message) => { const el = document.getElementById(`step${step}-error`); el.textContent = message || ''; el.hidden = !message; };
    const validateStep = (step) => {
        if (step === 1) {
            const unresolved = rows().findIndex((row) => !isResolved(stopState(row)));
            if (unresolved !== -1) { showError(1, `Choose location ${unresolved + 1} from the airport/helipad list or from Google search.`); rows()[unresolved].querySelector('[data-role="search"]').focus(); return false; }
            for (const id of ['departure_date', 'departure_time', 'passengers', 'passenger_weight_kg', 'baggage_kg', 'return_at']) {
                const input = document.getElementById(id);
                if (!input.checkValidity()) { showError(1, `Please check “${form.querySelector(`label[for="${id}"]`).textContent}”.`); input.focus(); return false; }
            }
        }
        if (step === 2) {
            if (!document.getElementById('aviation_service_id').value) { showError(2, 'Choose a service.'); return false; }
            if (!form.querySelector('input[name="aircraft_type_id"]:checked')) { showError(2, 'Choose a helicopter type.'); return false; }
        }
        showError(step, '');
        return true;
    };
    const summary = () => {
        const names = rows().map((row) => escapeHtml(stopState(row).name));
        if (tripType.value === 'round-trip' && names.length) names.push(names[0]);
        const selectedRadio = form.querySelector('input[name="aircraft_type_id"]:checked');
        const typeObj = loadedTypes.find((t) => Number(t.id) === Number(selectedRadio?.value));
        const type = selectedRadio?.closest('.type-card')?.querySelector('h3')?.textContent ?? '';
        const service = document.getElementById('aviation_service_id');
        const termsHtml = buildTermsHtml(typeObj);
        document.getElementById('journey-summary').innerHTML = `<dl class="summary-list"><dt>Route</dt><dd>${names.join(' → ')}</dd><dt>When</dt><dd>${escapeHtml(document.getElementById('departure_date').value)} at ${escapeHtml(document.getElementById('departure_time').value)} IST · ${escapeHtml(document.getElementById('passengers').value)} passengers</dd><dt>Flight</dt><dd>${escapeHtml(service.options[service.selectedIndex]?.text ?? '')} · ${escapeHtml(type)}</dd></dl>`
            + (termsHtml ? `<div class="notice" style="margin-top:14px;background:#f8fafc;border-left-color:var(--brand-primary);">${termsHtml}</div>` : '')
            + (document.getElementById('permission-note').hidden ? '' : `<p class="permission-note">${escapeHtml(document.getElementById('permission-note').textContent)}</p>`);
    };
    const goTo = (step) => {
        document.querySelectorAll('[data-step]').forEach((section) => { section.hidden = Number(section.dataset.step) !== step; });
        document.querySelectorAll('[data-step-indicator]').forEach((item) => {
            const n = Number(item.dataset.stepIndicator);
            item.classList.toggle('is-current', n === step);
            item.classList.toggle('is-done', n < step);
        });
        if (step === 2 && typesStale) loadTypes();
        if (step === 3) summary();
        window.scrollTo({ top: form.offsetTop - 120, behavior: 'smooth' });
    };
    form.querySelectorAll('[data-next]').forEach((button) => button.addEventListener('click', () => {
        const target = Number(button.dataset.next);
        if (validateStep(target - 1)) goTo(target);
    }));
    form.querySelectorAll('[data-back]').forEach((button) => button.addEventListener('click', () => goTo(Number(button.dataset.back))));
    form.addEventListener('submit', (event) => {
        for (const step of [1, 2]) {
            if (!validateStep(step)) { event.preventDefault(); goTo(step); validateStep(step); return; }
        }
        const contact = ['customer_name', 'mobile', 'email'].find((id) => !document.getElementById(id).checkValidity());
        if (contact) { event.preventDefault(); showError(3, 'Please fill in your name, mobile number and a valid email.'); document.getElementById(contact).focus(); return; }
        document.getElementById('submit-quote').disabled = true;
        document.getElementById('submit-quote').textContent = 'Calculating…';
    });
    if (googleKey) loadPlaces();
    goTo(startOnStep);
})();
</script>
@endsection
