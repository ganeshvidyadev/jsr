<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="HeliVista arranges private helicopter charters across India with verified operator sourcing and dedicated journey support.">
    <title>HeliVista | Your journey. Above everything.</title>
    <style>
        :root{--navy:#0b3b63;--deep:#082f4c;--blue:#0e476f;--card-blue:#10577e;--gold:#e2ad3e;--ink:#142531;--muted:#75828b;--light:#f4f7f8;--line:#dfe6eb}
        *{box-sizing:border-box}html{scroll-behavior:smooth;scroll-padding-top:24px}body{margin:0;font-family:Inter,Arial,Helvetica,sans-serif;color:var(--ink);background:#fff;-webkit-font-smoothing:antialiased}
        a{color:inherit;text-decoration:none}button,input,select{font:inherit}button,a,input,select{-webkit-tap-highlight-color:transparent}
        :focus-visible{outline:3px solid var(--gold);outline-offset:5px}.container{width:min(1280px,calc(100% - 160px));margin-inline:auto}
        .skip-link{position:absolute;top:10px;left:10px;transform:translateY(-160%);z-index:10;background:white;color:var(--ink);padding:12px}.skip-link:focus{transform:none}
        .hero-section{background:var(--navy);color:#fff}.header{height:104px;display:flex;align-items:center;justify-content:space-between;gap:28px}
        .brand{display:inline-flex;align-items:center;gap:12px;font-size:19px;letter-spacing:.04em;font-weight:700}
        .brand-mark{display:inline-grid;place-items:center;border:3px solid var(--gold);color:var(--gold);width:32px;height:32px;border-radius:50%;font-size:22px;line-height:1}
        .navigation{display:flex;align-items:center;gap:32px;font-size:12px;color:#d4e1eb}
        .button{display:inline-flex;align-items:center;justify-content:center;gap:20px;border:1px solid transparent;border-radius:999px;padding:17px 25px;font-size:12px;font-weight:700;letter-spacing:.01em;cursor:pointer;transition:background .2s,transform .2s}
        .button:hover{transform:translateY(-2px)}.button-gold{background:var(--gold);color:var(--deep)}.button-gold:hover{background:#f0bd52}
        .button-outline{border-color:#376080;color:#dce8f0;background:transparent}.button-outline:hover{background:#174c74}
        .button-dark{background:#102f40;color:white}.navigation .button{font-size:10px;padding:12px 19px}
        .hero{display:grid;grid-template-columns:1.2fr 1fr;gap:100px;align-items:start;padding-top:35px;padding-bottom:140px;min-height:716px}
        .hero-copy{padding-top:49px}.eyebrow{text-transform:uppercase;font-size:10px;font-weight:700;letter-spacing:.12em;color:#be8a27;margin:0 0 30px}
        .hero .eyebrow{color:var(--gold)}h1{font-size:clamp(40px,4.35vw,66px);font-weight:600;line-height:1.08;letter-spacing:-.035em;margin:0 0 25px}
        .hero-description{max-width:570px;color:#a9bfd0;line-height:1.65;font-size:17px;margin:0 0 34px}.hero-actions{display:flex;flex-wrap:wrap;gap:14px}.hero-note{color:#7e9eb6;font-size:11px;margin-top:23px}
        .quote-card{background:#f8fafc;border-radius:22px;padding:32px;color:var(--ink);box-shadow:0 24px 40px #05244055}
        .quote-card h2{font-size:22px;font-weight:600;letter-spacing:-.03em;margin:0 0 14px}.quote-card p{font-size:12px;color:var(--muted);margin:0 0 25px;line-height:1.6}
        .quote-fields{display:grid;gap:14px}.quote-field{background:#fff;border:1px solid var(--line);padding:11px 15px 8px}
        .quote-field label{display:block;font-size:9px;letter-spacing:.09em;color:#8a98a4;text-transform:uppercase;margin-bottom:5px}
        .quote-field input,.quote-field select{width:100%;border:0;border-radius:0;outline-offset:2px;background:transparent;color:var(--navy);font-size:13px;min-height:23px}
        .quote-field input::placeholder{color:#55758e;opacity:1}.quote-submit{width:100%;background:#0f5077;color:white;border:0;border-radius:8px;padding:19px;font-size:11px;margin-top:17px;cursor:pointer}.quote-submit:hover{background:#0a3d5e}
        .trust-strip{background:var(--light)}.trust-grid{display:grid;grid-template-columns:repeat(4,1fr);padding-block:37px;gap:35px}.trust-grid strong{display:block;font-size:18px;margin-bottom:7px}.trust-grid span{font-size:11px;color:var(--muted)}
        .services{padding-block:88px 125px}.section-heading{text-align:center;margin:0 auto 66px;max-width:660px}.section-heading .eyebrow{margin-bottom:28px}
        h2{font-weight:600;font-size:40px;line-height:1.2;letter-spacing:-.035em;margin:0 0 24px}.section-heading>p:last-child{color:var(--muted);font-size:16px;line-height:1.6;margin:0}
        .service-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}.service-card{border:1px solid var(--line);background:var(--light);border-radius:14px;padding:25px;min-height:263px;display:flex;flex-direction:column;position:relative}
        .service-symbol{display:grid;place-items:center;width:38px;height:38px;border-radius:50%;background:#102f40;color:var(--gold);font-size:14px;margin-bottom:19px}
        .service-index{position:absolute;right:24px;top:28px;font-size:10px;color:#a7b4bd}.service-card h3{font-size:20px;letter-spacing:-.025em;margin:0 0 15px;font-weight:600}
        .service-card p{font-size:13px;line-height:1.7;color:var(--muted);margin:0 0 26px}.service-link{color:#b28229;font-size:11px;margin-top:auto;align-self:start}.service-link:hover{text-decoration:underline}
        .process{background:var(--blue);color:white;padding-block:82px 56px}.process .section-heading{margin-bottom:43px}.process .eyebrow{color:var(--gold)}.process h2{font-size:40px}
        .steps{display:grid;grid-template-columns:repeat(4,1fr);gap:20px}.step{background:var(--card-blue);border-radius:13px;padding:29px 25px;min-height:310px}
        .step-number{color:var(--gold);font-size:11px;display:block;margin-bottom:26px}.step h3{font-size:19px;font-weight:600;letter-spacing:-.025em;margin:0 0 17px}.step p{color:#9fc0d2;font-size:13px;line-height:1.75;margin:0}
        .step:after{content:"";display:block;width:45px;height:2px;background:#c89d45;margin-top:38px}.process-note{text-align:center;color:#8caec2;font-size:11px;margin:48px 0 0}
        .safety{background:var(--light);padding-block:90px 110px}.safety-grid{display:grid;grid-template-columns:1fr 1fr;gap:100px;align-items:center}.safety-copy .eyebrow{margin-bottom:29px}.safety-copy h2{max-width:480px}
        .safety-copy>p:not(.eyebrow){font-size:15px;color:var(--muted);line-height:1.7;max-width:495px;margin-bottom:30px}
        .safety-list{display:grid;gap:13px}.safety-item{background:white;border-radius:11px;padding:20px;display:flex;gap:17px;align-items:start}
        .safety-check{flex-shrink:0;width:25px;height:25px;border-radius:50%;display:grid;place-items:center;background:var(--gold);color:white;font-size:13px}
        .safety-item h3{font-size:14px;margin:0 0 8px;font-weight:600}.safety-item p{color:#87939c;font-size:11px;line-height:1.6;margin:0}
        .closing{background:var(--deep);color:white;padding-top:72px}.closing-panel{text-align:center;background:linear-gradient(105deg,#14384b,#1b4a5c);border-radius:22px;padding:52px 25px 45px}
        .closing-panel .eyebrow{color:var(--gold);margin-bottom:22px}.closing-panel h2{font-size:34px;margin-bottom:19px}.closing-panel>p:not(.eyebrow){color:#99b0bd;font-size:14px;margin:0 0 32px}
        .footer{padding-block:83px 46px;display:flex;justify-content:space-between;align-items:center;gap:35px}.footer-brand{font-size:17px;font-weight:600;letter-spacing:.06em}.footer p{font-size:10px;color:#7f9caf;line-height:1.7;margin-bottom:0}
        .footer-nav{display:flex;gap:25px;font-size:10px;color:#b1c3ce}.footer-legal{text-align:right;max-width:270px}
        @media(min-width:1600px){.hero{gap:150px}}
        @media(max-width:1100px){.container{width:calc(100% - 80px)}.hero{gap:45px;min-height:650px;padding-bottom:90px}.navigation{gap:20px}.safety-grid{gap:50px}.step{padding:24px 18px}.footer{flex-wrap:wrap}}
        @media(max-width:760px){.container{width:calc(100% - 40px)}.header{height:auto;min-height:95px;flex-wrap:wrap;padding-block:22px;gap:20px}.brand{font-size:17px}.navigation{gap:18px;flex-wrap:wrap;font-size:11px}.navigation .button{padding:10px 15px}.hero{grid-template-columns:1fr;gap:42px;padding-block:18px 60px;min-height:auto}.hero-copy{padding-top:20px}h1{font-size:48px}.hero-description{font-size:16px}.hero .eyebrow{margin-bottom:23px}.quote-card{padding:26px;border-radius:18px}.trust-grid{grid-template-columns:repeat(2,1fr);gap:27px;padding-block:30px}.trust-grid strong{font-size:17px}.services{padding-block:65px}.section-heading{margin-bottom:36px}h2,.process h2{font-size:32px}.section-heading>p:last-child{font-size:14px}.service-grid{grid-template-columns:repeat(2,1fr);gap:14px}.service-card{padding:21px;min-height:265px}.service-card h3{font-size:18px}.process{padding-block:60px 38px}.steps{grid-template-columns:repeat(2,1fr);gap:14px}.step{min-height:250px}.step h3{font-size:18px}.process-note{line-height:1.7;margin-top:32px}.safety{padding-block:60px}.safety-grid{grid-template-columns:1fr;gap:35px}.closing{padding-top:40px}.closing-panel{padding:40px 22px}.closing-panel h2{font-size:29px}.footer{padding-block:45px 30px;align-items:start;gap:25px}.footer-nav{flex-wrap:wrap;gap:20px}.footer-legal{text-align:left;max-width:none;width:100%}}
        @media(max-width:420px){.navigation{gap:14px}.navigation .button{font-size:9px}.hero-actions .button{padding:15px 20px}.service-grid,.steps{grid-template-columns:1fr}.service-card{min-height:245px}.step{min-height:220px}.trust-grid span{font-size:10px}}
        @media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}.button{transition:none}.button:hover{transform:none}}
    </style>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<main id="main">
<div class="hero-section">
    <header class="container header">
        <a class="brand" href="{{ url('/') }}" aria-label="HeliVista home"><span class="brand-mark" aria-hidden="true">+</span> HELIVISTA</a>
        <nav class="navigation" aria-label="Main navigation">
            <a href="#services">Services</a><a href="#how-it-works">How it works</a><a href="#safety">Safety</a><a href="#about">About</a>
            <a class="button button-gold" href="{{ route('flights.create') }}">REQUEST A QUOTE</a>
        </nav>
    </header>
        <section class="container hero" aria-labelledby="hero-title">
            <div class="hero-copy">
                <p class="eyebrow">Private helicopter charters</p>
                <h1 id="hero-title">Your journey.<br>Above everything.</h1>
                <p class="hero-description">Private helicopter charter, corporate travel and bespoke aerial experiences — matched with verified operators and managed end to end.</p>
                <div class="hero-actions"><a class="button button-gold" href="#quote">Plan my charter <span aria-hidden="true">→</span></a><a class="button button-outline" href="#services">Explore services</a></div>
                <p class="hero-note">Air journeys · No hidden fees · Transparent process</p>
            </div>
            <form class="quote-card" id="quote" action="{{ route('charter-request.create') }}" method="GET">
                <h2>Where would you like to fly?</h2>
                <p>Tell us the essentials. Our charter team will take it from here.</p>
                <div class="quote-fields">
                    <div class="quote-field"><label for="origin">From</label><input id="origin" name="origin" placeholder="Delhi / Gurugram" maxlength="150" required></div>
                    <div class="quote-field"><label for="destination">To</label><input id="destination" name="destination" placeholder="Jaipur, Rajasthan" maxlength="150" required></div>
                    <div class="quote-field"><label for="departure_date">Travel date</label><input id="departure_date" name="departure_date" type="date" min="{{ now()->toDateString() }}" required></div>
                    <div class="quote-field"><label for="passengers">Passengers</label><select id="passengers" name="passengers">@foreach(range(1, 20) as $count)<option value="{{ $count }}">{{ $count }} {{ $count === 1 ? 'passenger' : 'passengers' }}</option>@endforeach</select></div>
                </div>
                <button class="quote-submit" type="submit">GET CHARTER OPTIONS</button>
            </form>
        </section>
</div>
<section class="trust-strip" aria-label="Our approach"><div class="container trust-grid">
    <div><strong>Verified</strong><span>Operator sourcing</span></div><div><strong>End-to-end</strong><span>Dedicated coordination</span></div><div><strong>PAN-INDIA</strong><span>Journey planning</span></div><div><strong>Transparent</strong><span>Quotation process</span></div>
</div></section>
<section class="container services" id="services">
    <div class="section-heading"><p class="eyebrow">A charter for every occasion</p><h2>A helicopter for every mission</h2><p>From the city to the extraordinary. Private air mobility for celebrations, connections that matter,<br> and places worth the journey.</p></div>
    <div class="service-grid">
        @foreach([
            ['Private Charter', 'Point-to-point travel on your terms. Wherever your journey leads.', '01'],
            ['Corporate Mobility', 'Board meetings, remote sites and time-critical journeys. A smarter way to move.', '02'],
            ['Wedding Flights', 'Arrive in style. Beautifully coordinated aerial entrances for your big day.', '03'],
            ['Pilgrimage Journeys', 'Access to sacred places with care, comfort and considered planning.', '04'],
            ['Luxury Escapes', 'Remarkable views. Exceptional experiences. Private journeys beyond the ordinary.', '05'],
            ['Aerial & Industrial', 'Filming, photography, surveying and specialist operations support.', '06'],
        ] as [$title, $description, $number])
        <article class="service-card"><span class="service-symbol" aria-hidden="true">✦</span><span class="service-index">{{ $number }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><a class="service-link" href="{{ route('charter-request.create') }}" aria-label="Explore {{ $title }}">Explore service <span aria-hidden="true">→</span></a></article>
        @endforeach
    </div>
</section>
<section class="process" id="how-it-works">
    <div class="container">
        <div class="section-heading"><p class="eyebrow">Expertly coordinated. Simply arranged.</p><h2>From request to rotors-up</h2></div>
        <div class="steps">
            @foreach([
                ['01', 'Share your journey', 'Tell us your route, date, passengers and any preferences that make your trip yours.'],
                ['02', 'We match & verify', 'Our team sources suitable aircraft, checks operators and coordinates options.'],
                ['03', 'Compare clear quotes', 'Review transparent pricing with clear inclusions, terms and no hidden surprises.'],
                ['04', 'Confirm with confidence', 'Your booking is confirmed only after payment and the operator’s final confirmation.'],
            ] as [$number, $title, $description])
            <article class="step"><span class="step-number">{{ $number }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p></article>
            @endforeach
        </div>
        <p class="process-note">Air availability is subject to operational clearance and operator confirmation.</p>
    </div>
</section>
<section class="safety" id="safety">
    <div class="container safety-grid">
        <div class="safety-copy"><p class="eyebrow">Not just a flight.</p><h2>The calm behind every<br>complex journey.</h2><p>HeliVista brings clarity to every step of your journey. We coordinate operator checks, route planning and the details that matter — so you can focus on what comes next.</p><a class="button button-dark" href="{{ route('charter-request.create') }}">Speak to a charter specialist <span aria-hidden="true">→</span></a></div>
        <div class="safety-list">
            @foreach([
                ['Verified operator network', 'Authorized internal review of operator credentials and documentation.'],
                ['Transparent commercial terms', 'Clear inclusions, exclusions, payment terms and cancellation conditions.'],
                ['End-to-end concierge', 'Support through planning, operator coordination and travel arrangements.'],
                ['Built for India', 'Coordinated helicopter journeys for a diverse landscape and your priorities.'],
            ] as [$title, $description])
            <article class="safety-item"><span class="safety-check" aria-hidden="true">✓</span><div><h3>{{ $title }}</h3><p>{{ $description }}</p></div></article>
            @endforeach
        </div>
    </div>
</section>
<section class="closing" id="about">
    <div class="container">
        <div class="closing-panel"><p class="eyebrow">Your next journey starts here</p><h2>Tell us where. We’ll make the sky simpler.</h2><p>Share your route and preferences. We’ll bring together the right options for your next journey.</p><a class="button button-gold" href="{{ route('charter-request.create') }}">REQUEST MY CHARTER <span aria-hidden="true">→</span></a></div>
        <footer class="footer">
            <div><a class="footer-brand" href="{{ url('/') }}">HELIVISTA</a><p>Private helicopter journeys, thoughtfully coordinated.<br>India-wide charter planning and support.</p></div>
            <nav class="footer-nav" aria-label="Footer navigation"><a href="#services">Services</a><a href="#safety">Safety</a><a href="#how-it-works">How it works</a><a href="#about">About</a><a href="{{ route('login') }}">Staff login</a></nav>
            <div class="footer-legal"><p>© {{ now()->year }} HeliVista. All rights reserved.<br>Charters arranged through independent operators.<br>All flights subject to operator and regulatory approval.</p></div>
        </footer>
    </div>
</section>
    </main>
</body>
</html>
