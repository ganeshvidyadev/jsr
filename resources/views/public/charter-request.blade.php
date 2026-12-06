<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Plan your helicopter charter with JSR Aviation. Share your journey for verified operator sourcing and a personalized quotation.">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <title>Get Helicopter Quote | JSR Aviation</title>
    <style>
        :root{--navy:#0b3b63;--deep:#082f4c;--blue:#0e476f;--gold:#e2ad3e;--ink:#142531;--muted:#75828b;--light:#f4f7f8;--line:#dfe6eb}
        *{box-sizing:border-box}body{margin:0;font-family:Inter,Arial,Helvetica,sans-serif;color:var(--ink);background:var(--light);-webkit-font-smoothing:antialiased}
        a{color:inherit;text-decoration:none}input,select,textarea,button{font:inherit}:focus-visible{outline:3px solid var(--gold);outline-offset:4px}
        .container{width:min(1280px,calc(100% - 160px));margin-inline:auto}.masthead{background:var(--navy);color:#fff}
        .header{min-height:104px;display:flex;align-items:center;justify-content:space-between;gap:28px}
        .brand{display:inline-flex;align-items:center;gap:12px;font-size:19px;letter-spacing:.04em;font-weight:700}
        .brand-mark{display:inline-grid;place-items:center;border:3px solid var(--gold);color:var(--gold);width:32px;height:32px;border-radius:50%;font-size:22px;line-height:1}
        .navigation{display:flex;align-items:center;gap:32px;font-size:12px;color:#d4e1eb}.navigation a:hover{color:var(--gold)}
        .button{display:inline-flex;align-items:center;justify-content:center;gap:20px;border:1px solid transparent;border-radius:999px;padding:17px 25px;font-size:12px;font-weight:700;cursor:pointer;background:var(--gold);color:var(--deep)}
        .button:hover{background:#f0bd52}.navigation .button{font-size:10px;padding:12px 19px}
        .intro{padding-block:40px 96px;max-width:780px}.breadcrumb{display:inline-block;color:#a9bfd0;font-size:12px;margin-bottom:34px}.breadcrumb:hover{color:#fff}
        .eyebrow{font-size:10px;letter-spacing:.13em;text-transform:uppercase;color:var(--gold);font-weight:700;margin:0 0 23px}
        h1{font-size:clamp(36px,4vw,58px);line-height:1.1;letter-spacing:-.035em;font-weight:600;margin:0 0 24px}
        .intro-copy{color:#a9bfd0;font-size:16px;line-height:1.75;max-width:610px;margin:0}
        .request-layout{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:35px;align-items:start;margin-top:-38px;padding-bottom:80px;position:relative}
        .form-panel{background:white;border:1px solid var(--line);border-radius:20px;box-shadow:0 12px 36px #082f4c08;overflow:hidden}
        .form-heading{padding:32px 36px;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;gap:20px}
        h2{font-size:24px;letter-spacing:-.025em;font-weight:600;margin:0 0 8px}.form-heading p{font-size:12px;color:var(--muted);margin:0;line-height:1.6}
        .form-tag{font-size:9px;letter-spacing:.08em;color:#99701e;background:#fcf6e8;padding:9px 12px;border-radius:999px;white-space:nowrap}
        fieldset{border:0;margin:0;padding:30px 36px 34px;min-width:0}fieldset+fieldset{border-top:1px solid var(--line)}
        legend{float:left;width:100%;padding:0;margin-bottom:24px;font-size:17px;font-weight:600;letter-spacing:-.02em;display:flex;align-items:center;gap:12px}
        .section-number{display:inline-grid;place-items:center;width:28px;height:28px;border-radius:50%;background:var(--light);color:#ad7c24;font-size:10px}
        .grid{clear:both;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:21px}.field{min-width:0}
        label{display:block;font-size:11px;font-weight:600;color:#536a7a;margin-bottom:9px}
        input,select,textarea{display:block;width:100%;min-width:0;border:1px solid var(--line);border-radius:7px;background:#fbfcfd;color:var(--navy);padding:13px 14px;font-size:13px;min-height:45px}
        input::placeholder,textarea::placeholder{color:#91a0ac}input:focus,select:focus,textarea:focus{border-color:#66859d;background:#fff}
        textarea{resize:vertical;min-height:120px}.full{grid-column:1/-1}.passenger-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
        .checks{display:flex;flex-wrap:wrap;gap:12px}.check{display:flex;align-items:center;gap:10px;border:1px solid var(--line);border-radius:7px;padding:13px 15px;background:#fbfcfd;margin:0;cursor:pointer;font-size:12px;font-weight:400}
        .check input{width:16px;min-height:16px;height:16px;accent-color:var(--navy);margin:0;padding:0}.field-hint{font-size:11px;color:var(--muted);line-height:1.7;margin:10px 0 0}
        .submit-row{padding:26px 36px;background:#f8fafb;border-top:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;gap:22px}
        .submit-row p{font-size:11px;color:var(--muted);line-height:1.7;max-width:300px;margin:0}.submit-row .button{flex-shrink:0}
        .errors{margin:24px 36px 0;padding:18px 20px;border:1px solid #efc4bd;background:#fff5f3;color:#98362a;border-radius:10px;font-size:13px;line-height:1.7}.errors p{margin:0;font-weight:600}.errors ul{padding-left:20px;margin-bottom:0}
        .support{display:grid;gap:20px}.support-card{border-radius:17px;padding:29px;background:white;border:1px solid var(--line)}
        .support-card h2{font-size:21px;line-height:1.3;margin-bottom:23px}.next-steps{list-style:none;padding:0;margin:0;display:grid;gap:25px}
        .next-steps li{display:flex;gap:13px}.step-number{flex-shrink:0;width:26px;height:26px;display:grid;place-items:center;border-radius:50%;font-size:10px;background:#f9f1de;color:#a7761c}
        .next-steps h3{font-size:13px;margin:2px 0 8px;font-weight:600}.next-steps p,.support-card>p{font-size:12px;color:var(--muted);line-height:1.75;margin:0}
        .assurance{background:var(--deep);color:white;border:0}.assurance h2{font-size:23px;margin-bottom:15px}.assurance>p{color:#a9bfd0}
        .assurance-list{list-style:none;padding:20px 0 0;margin:0;display:grid;gap:16px;font-size:12px;color:#c8d8e3}.assurance-list li{display:flex;gap:10px}.tick{color:var(--gold)}
        .support-note{font-size:11px;color:var(--muted);line-height:1.8;margin:0;padding:0 8px}
        .footer{background:var(--deep);color:#fff}.footer-inner{padding-block:40px;display:flex;align-items:center;justify-content:space-between;gap:30px}
        .footer-brand{font-size:17px;font-weight:600;letter-spacing:.06em}.footer p{font-size:10px;color:#7f9caf;line-height:1.7;margin-bottom:0}
        .footer-nav{display:flex;gap:24px;font-size:11px;color:#b1c3ce}.skip-link{position:absolute;top:10px;left:10px;transform:translateY(-160%);z-index:10;background:#fff;padding:12px}.skip-link:focus{transform:none}
        @media(max-width:1100px){.container{width:calc(100% - 80px)}.request-layout{grid-template-columns:minmax(0,1fr) 280px;gap:24px}.navigation{gap:20px}.form-heading,fieldset,.submit-row{padding-left:25px;padding-right:25px}.submit-row{flex-direction:column;align-items:start}.errors{margin-inline:25px}}
        @media(max-width:800px){.container{width:calc(100% - 40px)}.header{flex-wrap:wrap;padding-block:22px;gap:20px;min-height:95px}.navigation{gap:18px;flex-wrap:wrap;font-size:11px}.navigation .button{padding:10px 15px}.intro{padding-block:25px 75px}.intro-copy{font-size:15px}.request-layout{grid-template-columns:1fr;padding-bottom:50px}.support{grid-template-columns:1fr 1fr}.support-note{grid-column:1/-1}.footer-inner{flex-wrap:wrap}.footer-nav{flex-wrap:wrap;gap:20px}}
        @media(max-width:520px){.grid,.support{grid-template-columns:1fr}.form-heading{align-items:start;flex-direction:column;gap:12px}.form-heading,fieldset,.submit-row{padding:24px 20px}.errors{margin-inline:20px}.full{grid-column:auto}.support-note{grid-column:auto}.passenger-grid{gap:9px}.passenger-grid input{padding-inline:10px}.submit-row .button{width:100%}.checks{flex-direction:column}.check{width:100%}.navigation{gap:14px}.brand{font-size:17px}.intro h1{font-size:38px}}
    </style>
</head>
<body>
<a class="skip-link" href="#enquiry-form">Skip to enquiry form</a>
<div class="masthead">
    <header class="container header">
        <a class="brand" href="{{ url('/') }}" aria-label="JSR Aviation home" style="display: flex; align-items: center; gap: 12px;">
            <img src="{{ asset('images/logo-transparent.png') }}" alt="JSR Aviation Logo" style="height: 44px; width: auto; max-width: 120px; object-fit: contain;">
            <span>JSR AVIATION</span>
        </a>
        <nav class="navigation" aria-label="Main navigation">
            <a href="{{ url('/') }}#services">Services</a><a href="{{ url('/') }}#how-it-works">How it works</a><a href="{{ url('/') }}#safety">Safety</a><a href="{{ url('/') }}#about">About</a>
            <a class="button" href="#enquiry-form" aria-current="page">REQUEST A QUOTE</a>
        </nav>
    </header>
    <div class="container"><section class="intro">
        <a class="breadcrumb" href="{{ url('/') }}">← Back to JSR Aviation</a>
        <p class="eyebrow">Your next journey starts here</p><h1>Tell us where.<br>We’ll take care of the details.</h1>
        <p class="intro-copy">A private escape, an important meeting or a moment worth celebrating. Share your plans and we’ll source the right charter options for you.</p>
    </section></div>
</div>
<main class="container request-layout">
    <form id="enquiry-form" class="form-panel" method="POST" action="{{ route('charter-request.store') }}">
        @csrf
        <div class="form-heading"><div><h2>Get Helicopter Quote</h2><p>Tell us about your journey. Fields marked * are required.</p></div><span class="form-tag">PERSONALIZED CHARTER PLANNING</span></div>
        @if($errors->any())<div class="errors" role="alert"><p>Please review your details.</p><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <fieldset><legend><span class="section-number" aria-hidden="true">01</span> Your details</legend><div class="grid">
            <div class="field"><label for="customer-type">Customer type</label><select id="customer-type" name="customer[customer_type]">@foreach($customerTypes as $option)<option value="{{ $option->value }}" @selected(old('customer.customer_type') === $option->value)>{{ str($option->value)->replace('-', ' ')->title() }}</option>@endforeach</select></div>
            <div class="field"><label for="company">Company</label><input id="company" type="text" maxlength="150" autocomplete="organization" name="customer[company]" value="{{ old('customer.company') }}"></div>
            <div class="field"><label for="first-name">First name *</label><input id="first-name" type="text" maxlength="100" autocomplete="given-name" required name="customer[first_name]" value="{{ old('customer.first_name') }}"></div>
            <div class="field"><label for="last-name">Last name</label><input id="last-name" type="text" maxlength="100" autocomplete="family-name" name="customer[last_name]" value="{{ old('customer.last_name') }}"></div>
            <div class="field"><label for="email">Email address *</label><input id="email" type="email" maxlength="255" autocomplete="email" placeholder="you@example.com" required name="customer[email]" value="{{ old('customer.email') }}"></div>
            <div class="field"><label for="phone">Phone number *</label><input id="phone" type="tel" maxlength="20" autocomplete="tel" placeholder="+91" required name="customer[phone]" value="{{ old('customer.phone') }}"></div>
            <div class="field"><label for="whatsapp">WhatsApp number</label><input id="whatsapp" type="tel" maxlength="20" placeholder="If different from your phone number" name="customer[whatsapp]" value="{{ old('customer.whatsapp') }}"></div>
        </div></fieldset>
        <fieldset><legend><span class="section-number" aria-hidden="true">02</span> Your journey</legend><div class="grid">
            <div class="field"><label for="trip-type">Trip type</label><select id="trip-type" name="trip_type">@foreach($tripTypes as $option)<option value="{{ $option->value }}" @selected(old('trip_type') === $option->value)>{{ str($option->value)->replace('-', ' ')->title() }}</option>@endforeach</select></div>
            <div class="field"><label for="purpose">Purpose of travel</label><select id="purpose" name="purpose">@foreach($purposes as $option)<option value="{{ $option->value }}" @selected(old('purpose') === $option->value)>{{ str($option->value)->replace('-', ' ')->title() }}</option>@endforeach</select></div>
            <div class="field"><label for="origin">Flying from *</label><input id="origin" type="text" maxlength="150" data-helipad-search data-target-id="origin_location_id" autocomplete="off" placeholder="Search helipad, airport or city" required name="segments[0][origin_text]" value="{{ old('segments.0.origin_text', $prefill['origin'] ?? '') }}"><input type="hidden" id="origin_location_id" name="segments[0][origin_location_id]" value="{{ old('segments.0.origin_location_id', $prefill['origin_location_id'] ?? '') }}"></div>
            <div class="field"><label for="destination">Flying to *</label><input id="destination" type="text" maxlength="150" data-helipad-search data-target-id="destination_location_id" autocomplete="off" placeholder="Search destination helipad or city" required name="segments[0][destination_text]" value="{{ old('segments.0.destination_text', $prefill['destination'] ?? '') }}"><input type="hidden" id="destination_location_id" name="segments[0][destination_location_id]" value="{{ old('segments.0.destination_location_id', $prefill['destination_location_id'] ?? '') }}"></div>
            <div class="field"><label for="departure-date">Departure date *</label><input id="departure-date" type="date" min="{{ now()->toDateString() }}" required name="segments[0][departure_date]" value="{{ old('segments.0.departure_date', $prefill['departure_date'] ?? '') }}"></div>
            <div class="field"><label for="departure-time">Preferred departure time</label><input id="departure-time" type="time" name="segments[0][preferred_departure_time]" value="{{ old('segments.0.preferred_departure_time') }}"></div>
            <div class="full passenger-grid">
                <div class="field"><label for="adults">Adults *</label><input id="adults" type="number" name="adults" min="1" value="{{ old('adults', $prefill['passengers'] ?? 1) }}" max="20" required></div>
                <div class="field"><label for="children">Children</label><input id="children" type="number" name="children" min="0" max="20" value="{{ old('children', 0) }}"></div>
                <div class="field"><label for="infants">Infants</label><input id="infants" type="number" name="infants" min="0" max="20" value="{{ old('infants', 0) }}"></div>
            </div>
            <div class="field"><label for="baggage">Approximate baggage</label><input id="baggage" type="text" maxlength="255" placeholder="Number of bags or approximate weight" name="approximate_baggage" value="{{ old('approximate_baggage') }}"></div>
            <div class="field"><label for="budget">Budget (INR)</label><input id="budget" type="number" min="0" placeholder="Optional" name="budget_amount" value="{{ old('budget_amount') }}"></div>
        </div></fieldset>
        <fieldset><legend><span class="section-number" aria-hidden="true">03</span> Make it your own</legend><div class="grid">
            <div class="full"><p class="field-hint" style="margin:0 0 14px">Let us know if you’d like help with your onward journey.</p><div class="checks">
                <label class="check" for="hotel"><input id="hotel" type="checkbox" name="hotel_required" value="1" @checked(old('hotel_required'))> Hotel stay</label>
                <label class="check" for="luxury-car"><input id="luxury-car" type="checkbox" name="luxury_car_required" value="1" @checked(old('luxury_car_required'))> Luxury car</label>
                <label class="check" for="ground-transport"><input id="ground-transport" type="checkbox" name="ground_transportation_required" value="1" @checked(old('ground_transportation_required'))> Ground transport</label>
            </div></div>
            <div class="field full"><label for="notes">Anything else we should know?</label><textarea id="notes" name="notes" rows="4" maxlength="5000" placeholder="Return journey details, additional stops, special assistance or anything that would make your trip more comfortable.">{{ old('notes') }}</textarea></div>
        </div></fieldset>
        <div class="submit-row"><p>This is an enquiry, not a confirmed booking. Our team will review your plans and coordinate suitable options.</p><button class="button" type="submit">Submit charter request <span aria-hidden="true">→</span></button></div>
    </form>
    <aside class="support" aria-label="Charter planning support">
        <section class="support-card"><p class="eyebrow" style="color:#b28229;margin-bottom:18px">A simpler way to fly</p><h2>What happens next?</h2>
            <ol class="next-steps">
                <li><span class="step-number" aria-hidden="true">01</span><div><h3>We review your journey</h3><p>Our team checks your route, preferences and travel requirements.</p></div></li>
                <li><span class="step-number" aria-hidden="true">02</span><div><h3>We source & verify</h3><p>Suitable aircraft and operators are reviewed for your charter.</p></div></li>
                <li><span class="step-number" aria-hidden="true">03</span><div><h3>You receive clear options</h3><p>Compare quotations with transparent inclusions and commercial terms.</p></div></li>
            </ol>
        </section>
        <section class="support-card assurance"><p class="eyebrow" style="color:var(--gold);margin-bottom:18px">The JSR Aviation approach</p><h2>The calm behind<br>every journey.</h2><p>Thoughtful coordination from your first enquiry to your final flight arrangements.</p><ul class="assurance-list"><li><span class="tick" aria-hidden="true">✓</span> Verified operator sourcing</li><li><span class="tick" aria-hidden="true">✓</span> Transparent quotations</li><li><span class="tick" aria-hidden="true">✓</span> Dedicated journey support</li></ul></section>
        <p class="support-note">Flights are subject to aircraft availability, operational clearance and operator confirmation. Payment alone does not confirm a flight.</p>
    </aside>
</main>
<footer class="footer"><div class="container footer-inner">
    <div>
        <a class="footer-brand" href="{{ url('/') }}" style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
            <img src="{{ asset('images/logo-transparent.png') }}" alt="JSR Aviation Logo" style="height: 36px; width: auto; max-width: 100px; object-fit: contain;">
            <span>JSR AVIATION</span>
        </a>
        <p>Private helicopter journeys, thoughtfully coordinated.</p>
    </div>
    <nav class="footer-nav" aria-label="Footer navigation"><a href="{{ url('/') }}#services">Services</a><a href="{{ url('/') }}#safety">Safety</a><a href="{{ url('/') }}#about">About</a><a href="{{ route('login') }}">Staff login</a></nav>
    <p>© {{ now()->year }} JSR Aviation. All rights reserved.<br>Charters arranged through independent operators.</p>
</div></footer>
@include('partials.helipad-autocomplete')
</body>
</html>
