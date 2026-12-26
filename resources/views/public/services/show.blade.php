<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <title>{{ $page['title'] }}</title>
    @include('partials.seo-head', [
        'title' => $page['title'],
        'description' => $page['meta_description'],
        'keywords' => $page['meta_keywords'],
        'canonical' => $page['url'],
        'schema' => [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Service',
                    'name' => $page['h1'],
                    'description' => $page['meta_description'],
                    'url' => $page['url'],
                    'areaServed' => 'IN',
                    'provider' => [
                        '@type' => 'Organization',
                        'name' => 'JSR Aviation Private Limited',
                        'url' => url('/'),
                        'telephone' => '+91-8595941674',
                        'email' => 'info@jsraviation.co.in',
                    ],
                ],
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        [
                            '@type' => 'ListItem',
                            'position' => 1,
                            'name' => 'Home',
                            'item' => url('/'),
                        ],
                        [
                            '@type' => 'ListItem',
                            'position' => 2,
                            'name' => $page['h1'],
                            'item' => $page['url'],
                        ],
                    ],
                ],
            ],
        ],
    ])
    <style>
        :root {
            --navy: #0b2e4f;
            --blue: #1e40af;
            --gold: #b48c36;
            --sky-tint: #f0f7ff;
            --ink: #0f172a;
            --text-secondary: #334155;
            --muted: #64748b;
            --light: #f8fafc;
            --white: #ffffff;
            --line: #e2e8f0;
            --shadow-sm: 0 1px 3px 0 rgb(0 0 0 / 0.05);
            --radius-md: 12px;
            --radius-lg: 20px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: var(--ink);
            background: var(--light);
            line-height: 1.65;
        }
        a { color: var(--blue); text-decoration: none; }
        a:hover { text-decoration: underline; }
        .container { width: min(1160px, calc(100% - 48px)); margin-inline: auto; }
        .site-header {
            position: sticky; top: 0; z-index: 40;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--line);
        }
        .header-inner {
            height: 84px; display: flex; align-items: center; justify-content: space-between; gap: 20px;
        }
        .brand {
            display: inline-flex; align-items: center; gap: 12px;
            font-size: 20px; font-weight: 800; color: var(--navy); text-decoration: none;
        }
        .brand:hover { text-decoration: none; }
        .brand-tag {
            font-size: 11px; color: var(--muted); font-weight: 600;
            letter-spacing: 0.06em; text-transform: uppercase; display: block; margin-top: -2px;
        }
        .navigation {
            display: flex; align-items: center; gap: 24px; font-size: 14px; font-weight: 500; color: var(--text-secondary);
        }
        .navigation a { color: inherit; }
        .navigation a:hover { color: var(--blue); text-decoration: none; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            border-radius: 9999px; padding: 11px 22px; font-size: 13.5px; font-weight: 600;
            border: 1px solid transparent; text-decoration: none; white-space: nowrap;
        }
        .btn:hover { text-decoration: none; }
        .btn-primary { background: var(--navy); color: #fff; }
        .btn-primary:hover { background: var(--blue); }
        .btn-outline { background: #fff; border-color: var(--line); color: var(--navy); }
        .btn-whatsapp { background: #166534; color: #fff; }
        .btn-sm { padding: 8px 16px; font-size: 12.5px; }
        .page-hero {
            background: linear-gradient(180deg, #f0f7ff 0%, #ffffff 100%);
            padding: 52px 0 42px; border-bottom: 1px solid var(--line);
        }
        .breadcrumb { font-size: 13px; color: var(--muted); margin-bottom: 14px; }
        .badge {
            display: inline-block; background: #dbeafe; color: var(--blue);
            font-size: 11.5px; font-weight: 700; padding: 4px 12px; border-radius: 9999px;
            margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.06em;
        }
        h1 {
            font-size: clamp(28px, 3.6vw, 44px); font-weight: 800; letter-spacing: -0.03em;
            color: var(--navy); margin: 0 0 14px; line-height: 1.15;
        }
        .hero-lead { max-width: 780px; color: var(--text-secondary); font-size: 16px; margin: 0 0 24px; }
        .cta-row { display: flex; flex-wrap: wrap; gap: 12px; }
        .content-wrap { padding: 40px 0 80px; display: grid; gap: 24px; }
        .card {
            background: var(--white); border: 1px solid var(--line); border-radius: var(--radius-lg);
            padding: 32px; box-shadow: var(--shadow-sm);
        }
        .card h2 {
            font-size: 21px; font-weight: 800; color: var(--navy); margin: 0 0 14px; letter-spacing: -0.02em;
        }
        .card p, .card li { font-size: 14.5px; color: var(--text-secondary); }
        .card ul { margin: 12px 0 0; padding-left: 20px; display: grid; gap: 8px; }
        .route-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 14px; margin-top: 14px; }
        .route-card {
            background: var(--light); border: 1px solid var(--line); border-radius: var(--radius-md); padding: 16px;
        }
        .route-card strong { display: block; font-size: 15px; color: var(--navy); margin-bottom: 4px; }
        .route-card .time { font-size: 12.5px; font-weight: 600; color: var(--blue); margin-bottom: 4px; }
        .route-card .use { font-size: 13px; color: var(--muted); }
        .alert-box {
            background: #fffbeb; border: 1px solid #fde68a; border-left: 4px solid #d97706;
            color: #92400e; border-radius: 10px; padding: 16px 20px; font-size: 14px; line-height: 1.6;
        }
        .indicative-box {
            background: var(--sky-tint); border: 1px solid #bfdbfe; border-left: 4px solid var(--blue);
            color: var(--text-secondary); border-radius: 10px; padding: 16px 20px; font-size: 14px; line-height: 1.6;
            margin-bottom: 16px;
        }
        .steps-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-top: 14px; }
        .step-box {
            background: var(--light); border: 1px solid var(--line); border-radius: var(--radius-md); padding: 18px;
        }
        .step-num {
            width: 28px; height: 28px; border-radius: 50%; background: #dbeafe; color: var(--blue);
            display: grid; place-items: center; font-weight: 800; font-size: 12.5px; margin-bottom: 10px;
        }
        .step-box h3 { font-size: 15px; color: var(--navy); margin: 0 0 6px; }
        .step-box p { font-size: 13.5px; margin: 0; }
        .faq-list { display: grid; gap: 12px; }
        .faq-item {
            background: var(--light); border: 1px solid var(--line); border-radius: 12px; padding: 16px 18px;
        }
        .faq-item summary {
            cursor: pointer; font-weight: 700; color: var(--navy); font-size: 15px;
        }
        .faq-item p { margin: 10px 0 0; font-size: 14px; }
        .other-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; }
        .other-link {
            display: block; background: var(--light); border: 1px solid var(--line); border-radius: var(--radius-md);
            padding: 16px; color: inherit; text-decoration: none;
        }
        .other-link:hover { border-color: #93c5fd; text-decoration: none; }
        .other-link strong { display: block; color: var(--navy); font-size: 14.5px; margin-bottom: 4px; }
        .other-link span { font-size: 12.5px; color: var(--muted); }
        footer {
            background: #ffffff; border-top: 1px solid var(--line); padding: 40px 0;
            text-align: center; font-size: 13px; color: var(--muted);
        }
        .footer-links {
            display: flex; justify-content: center; flex-wrap: wrap; gap: 18px; margin-bottom: 12px; font-weight: 500;
        }
        @media (max-width: 900px) {
            .steps-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 680px) {
            .container { width: calc(100% - 32px); }
            .header-inner { height: auto; padding: 14px 0; flex-direction: column; gap: 12px; }
            .navigation { flex-wrap: wrap; justify-content: center; gap: 14px; font-size: 13px; }
            .steps-grid { grid-template-columns: 1fr; }
            .card { padding: 22px 18px; }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="{{ url('/') }}" aria-label="JSR Aviation homepage">
                <img src="{{ asset('images/logo-transparent.png') }}" alt="JSR Aviation Logo" style="height: 48px; width: auto; max-width: 140px; object-fit: contain; display: block;">
                <div>
                    <div>JSR AVIATION</div>
                    <span class="brand-tag">Helicopter Charter Marketplace</span>
                </div>
            </a>

            <nav class="navigation" aria-label="Main navigation">
                <a href="{{ url('/') }}">Home</a>
                <a href="{{ route('packages.index') }}">Packages</a>
                <a href="{{ route('about') }}">About Us</a>
                <a href="{{ route('terms') }}">Terms &amp; Conditions</a>
                <a href="{{ $page['quote_url'] }}">Get a Quote</a>
            </nav>

            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; justify-content: center;">
                <a class="btn btn-outline btn-sm" href="tel:+918595941674">Call Now</a>
                <a class="btn btn-whatsapp btn-sm" href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                <a class="btn btn-primary btn-sm" href="{{ $page['quote_url'] }}">Instant Quote →</a>
            </div>
        </div>
    </header>

    <main>
        <section class="page-hero">
            <div class="container">
                <div class="breadcrumb"><a href="{{ url('/') }}">Home</a> / {{ $page['h1'] }}</div>
                <span class="badge">{{ $page['badge'] }}</span>
                <h1>{{ $page['h1'] }}</h1>
                <p class="hero-lead">{{ $page['intro'] }}</p>
                <div class="cta-row">
                    <a class="btn btn-primary" href="{{ $page['quote_url'] }}">Get Instant Route Quote →</a>
                    @if($relatedPackage)
                        <a class="btn btn-outline" href="{{ route('packages.show', $relatedPackage->slug) }}">View Related Package</a>
                    @endif
                    <a class="btn btn-outline" href="tel:+918595941674">Call +91 8595941674</a>
                    <a class="btn btn-whatsapp" href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer">WhatsApp Desk</a>
                </div>
            </div>
        </section>

        <section class="container content-wrap">
            <article class="card">
                <h2>Indicative Cost Factors</h2>
                <div class="indicative-box">
                    <strong>Indicative estimate only.</strong> Final quotation is subject to operator confirmation, aircraft availability, route, positioning and applicable charges.
                </div>
                <ul>
                    @foreach($page['cost_factors'] as $factor)
                        <li>{{ $factor }}</li>
                    @endforeach
                </ul>
            </article>

            <article class="card">
                <h2>Relevant Routes &amp; Typical Flight-Time Guidance</h2>
                <p style="margin-top: -6px; color: var(--muted); font-size: 13.5px;">Approximate durations are air-time guidance only and remain subject to aircraft cruise speed, routing, winds, ATC clearances, and weather.</p>
                <div class="route-list">
                    @foreach($page['routes'] as $routeItem)
                        <div class="route-card">
                            <strong>{{ $routeItem['route'] }}</strong>
                            <div class="time">{{ $routeItem['time'] }}</div>
                            <div class="use">{{ $routeItem['use'] }}</div>
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="card">
                <h2>Capacity, Baggage &amp; Availability Conditions</h2>
                <p>{{ $page['capacity_note'] }}</p>
                <p style="margin-top: 12px;">All flights are operated by DGCA-approved independent Non-Scheduled Operator Permit (NSOP) carriers and remain subject to operator approval, weather and required clearances.</p>
            </article>

            <article class="card">
                <h2>Local Permission Requirements</h2>
                <div class="alert-box">
                    {{ $page['permissions'] }}
                </div>
            </article>

            <article class="card">
                <h2>Booking Steps</h2>
                <div class="steps-grid">
                    @foreach($page['booking_steps'] as $step)
                        <div class="step-box">
                            <div class="step-num">{{ $loop->iteration }}</div>
                            <h3>{{ $step['title'] }}</h3>
                            <p>{{ $step['detail'] }}</p>
                        </div>
                    @endforeach
                </div>
                <p style="margin-top: 16px; font-size: 13.5px; color: var(--muted);">
                    Review our <a href="{{ route('terms') }}#cancellation-refund">Cancellation &amp; Refund Policy</a> and <a href="{{ route('terms') }}">Terms &amp; Conditions</a> before making payment.
                </p>
            </article>

            <article class="card">
                <h2>Frequently Asked Questions</h2>
                <div class="faq-list">
                    @foreach($page['faqs'] as $faq)
                        <details class="faq-item" @if($loop->first) open @endif>
                            <summary>{{ $faq['q'] }}</summary>
                            <p>{{ $faq['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </article>

            <article class="card" style="background: linear-gradient(135deg, #0b2e4f 0%, #17426c 100%); color: #ffffff; border: none;">
                <h2 style="color: #ffffff;">Request an Indicative Estimate</h2>
                <p style="color: #dbeafe; max-width: 680px;">
                    Launch the Instant Route Planner with your route prefilled to review suitable helicopter types, or speak directly with our Gurugram operations desk.
                </p>
                <div class="cta-row">
                    <a class="btn" style="background: var(--gold); color: #fff;" href="{{ $page['quote_url'] }}">Start Instant Quote →</a>
                    <a class="btn btn-outline" style="background: rgba(255,255,255,0.12); border-color: rgba(255,255,255,0.35); color: #fff;" href="tel:+918595941674">Call +91 8595941674</a>
                    <a class="btn btn-whatsapp" href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer">WhatsApp Us</a>
                </div>
            </article>

            <article class="card">
                <h2>Explore Other Helicopter Services &amp; Regions</h2>
                <div class="other-grid">
                    @foreach($otherServices as $other)
                        <a class="other-link" href="{{ $other['url'] }}">
                            <strong>{{ $other['title'] }}</strong>
                            <span>{{ $other['summary'] }}</span>
                        </a>
                    @endforeach
                </div>
            </article>
        </section>
    </main>

    <footer>
        <div class="container">
            <div class="footer-links">
                <a href="{{ url('/') }}">Home</a>
                <a href="{{ route('packages.index') }}">Packages</a>
                <a href="{{ route('about') }}">About Us</a>
                <a href="{{ route('flights.create') }}">Instant Quote</a>
                <a href="{{ route('terms') }}">Terms &amp; Conditions</a>
                <a href="{{ route('terms') }}#cancellation-refund">Cancellation &amp; Refunds</a>
                <a href="{{ route('privacy') }}">Privacy Policy</a>
            </div>
            <p style="margin: 0;">© {{ now()->year }} JSR Aviation Private Limited. All rights reserved.</p>
            <p style="font-size: 12px; margin: 6px 0 0;">All flights are operated by DGCA-approved independent NSOP carriers. Subject to operator approval, weather and required clearances.</p>
        </div>
    </footer>
    @include('partials.mobile-cta-bar', ['quoteUrl' => $page['quote_url']])
</body>
</html>
