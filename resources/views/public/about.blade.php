<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <title>About JSR Aviation | Helicopter Charter Brokerage in Gurugram, India</title>
    @include('partials.seo-head', [
        'title' => 'About JSR Aviation | Helicopter Charter Brokerage in Gurugram, India',
        'description' => 'Learn about JSR Aviation Private Limited, our Gurugram flight operations desk, how we coordinate DGCA-approved NSOP helicopter operators, our two-stage confirmation process, and transparent policies.',
        'keywords' => 'About JSR Aviation, JSR Aviation Private Limited, helicopter charter broker Gurugram, DGCA NSOP charter coordination India',
        'canonical' => route('about'),
        'schema' => [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    'name' => 'JSR Aviation Private Limited',
                    'alternateName' => 'JSR Aviation',
                    'url' => url('/'),
                    'logo' => asset('images/logo.png'),
                    'email' => 'info@jsraviation.co.in',
                    'telephone' => '+91-8595941674',
                    'address' => [
                        '@type' => 'PostalAddress',
                        'streetAddress' => 'Unit No. 309, 3rd Floor, Tower-A of Eleven Bay (former SAS Tower), Support Area, Medicity, Sector-38',
                        'addressLocality' => 'Gurugram',
                        'addressRegion' => 'Haryana',
                        'postalCode' => '122001',
                        'addressCountry' => 'IN',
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
                            'name' => 'About Us',
                            'item' => route('about'),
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
            border-radius: 9999px; padding: 10px 20px; font-size: 13.5px; font-weight: 600;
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
            padding: 52px 0 40px; border-bottom: 1px solid var(--line);
        }
        .breadcrumb { font-size: 13px; color: var(--muted); margin-bottom: 14px; }
        .badge {
            display: inline-block; background: #dbeafe; color: var(--blue);
            font-size: 11.5px; font-weight: 700; padding: 4px 12px; border-radius: 9999px;
            margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.06em;
        }
        h1 {
            font-size: clamp(30px, 3.6vw, 44px); font-weight: 800; letter-spacing: -0.03em;
            color: var(--navy); margin: 0 0 12px; line-height: 1.15;
        }
        .hero-lead { max-width: 760px; color: var(--text-secondary); font-size: 16.5px; margin: 0; }
        .content-wrap { padding: 44px 0 80px; display: grid; gap: 24px; }
        .card {
            background: var(--white); border: 1px solid var(--line); border-radius: var(--radius-lg);
            padding: 34px; box-shadow: var(--shadow-sm);
        }
        .card h2 {
            font-size: 22px; font-weight: 800; color: var(--navy); margin: 0 0 14px; letter-spacing: -0.02em;
        }
        .card p, .card li { font-size: 15px; color: var(--text-secondary); }
        .card ul { margin: 12px 0 0; padding-left: 20px; display: grid; gap: 8px; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .pillar {
            background: var(--light); border: 1px solid var(--line); border-radius: var(--radius-md); padding: 22px;
        }
        .pillar h3 { font-size: 16px; color: var(--navy); margin: 0 0 8px; }
        .pillar p { font-size: 14px; margin: 0; }
        .contact-panel {
            background: var(--sky-tint); border: 1px solid #bfdbfe; border-radius: var(--radius-md);
            padding: 24px; display: grid; gap: 10px; font-size: 15px; color: var(--text-secondary);
        }
        .cta-row { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 20px; }
        footer {
            background: #ffffff; border-top: 1px solid var(--line); padding: 40px 0;
            text-align: center; font-size: 13px; color: var(--muted);
        }
        .footer-links {
            display: flex; justify-content: center; flex-wrap: wrap; gap: 18px; margin-bottom: 12px; font-weight: 500;
        }
        @media (max-width: 768px) {
            .container { width: calc(100% - 32px); }
            .header-inner { height: auto; padding: 14px 0; flex-direction: column; gap: 12px; }
            .navigation { flex-wrap: wrap; justify-content: center; gap: 14px; font-size: 13px; }
            .grid-2, .grid-3 { grid-template-columns: 1fr; }
            .card { padding: 24px 20px; }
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
                <a href="{{ route('about') }}" style="font-weight: 700; color: var(--blue);">About Us</a>
                <a href="{{ route('terms') }}">Terms &amp; Conditions</a>
                <a href="{{ route('flights.create') }}">Get a Quote</a>
            </nav>

            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; justify-content: center;">
                <a class="btn btn-outline btn-sm" href="tel:+918595941674">Call Now</a>
                <a class="btn btn-whatsapp btn-sm" href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                <a class="btn btn-primary btn-sm" href="{{ route('flights.create') }}">Instant Quote →</a>
            </div>
        </div>
    </header>

    <main>
        <section class="page-hero">
            <div class="container">
                <div class="breadcrumb"><a href="{{ url('/') }}">Home</a> / About Us</div>
                <span class="badge">Company &amp; Operations</span>
                <h1>About JSR Aviation</h1>
                <p class="hero-lead">
                    JSR Aviation Private Limited is an India-based helicopter charter brokerage and booking platform operating from Gurugram, Haryana. We connect private travelers, corporate teams, wedding planners, and pilgrims with independent DGCA-approved Non-Scheduled Operator Permit (NSOP) carriers.
                </p>
            </div>
        </section>

        <section class="container content-wrap">
            <article class="card">
                <h2>Our Brokerage Role &amp; Who Operates the Flight</h2>
                <p>
                    Transparency matters in private aviation. <strong>JSR Aviation Private Limited does not own or directly operate aircraft.</strong> We act strictly as an independent aviation charter brokerage and coordination desk:
                </p>
                <div class="grid-3" style="margin-top: 20px;">
                    <div class="pillar">
                        <h3>1. Route &amp; Indicative Estimate</h3>
                        <p>Our Instant Route Planner calculates straight-line air distance between selected airports, helipads, or custom locations to display indicative helicopter options and flight-time estimates.</p>
                    </div>
                    <div class="pillar">
                        <h3>2. Independent NSOP Operators</h3>
                        <p>All flights are operated solely by licensed third-party NSOP carriers holding valid Air Operator Certificates, airworthiness clearances, crew licensing, and passenger liability insurance under DGCA regulations.</p>
                    </div>
                    <div class="pillar">
                        <h3>3. Two-Stage Confirmation</h3>
                        <p>No payment is collected on initial enquiry. Your booking proceeds to advance payment only after the operating carrier reviews availability, route feasibility, positioning, and final pricing.</p>
                    </div>
                </div>
            </article>

            <div class="grid-2">
                <article class="card">
                    <h2>Flight Operations Desk</h2>
                    <p>
                        Our operations coordination team in Gurugram manages enquiry intake, air-distance estimate preparation, operator quotation dispatch, passenger KYC/manifest collection, and pre-flight communication between customers and assigned NSOP carriers.
                    </p>
                    <ul>
                        <li>Coordinate corporate charters, intercity transfers, weddings, flower showers, and sacred pilgrimage routes.</li>
                        <li>Highlight non-airport landing permission requirements (DM/SDM, Police NOC, Fire Brigade) upfront before dispatch.</li>
                        <li>Provide clear status updates across enquiry, operator review, payment verification, and final operational confirmation.</li>
                    </ul>
                    <p style="margin-top: 14px; font-size: 13.5px; color: var(--muted);">
                        Note: We publish operator credentials, customer case studies, or reviews only when verified and authorized with consent.
                    </p>
                </article>

                <article class="card">
                    <h2>Payment, Cancellation &amp; Policy Clarity</h2>
                    <p>
                        Before any payment is requested, your quotation clearly displays applicable charges, validity deadline, booking terms, and operator-specific cancellation slabs.
                    </p>
                    <ul>
                        <li><strong>Indicative Pricing:</strong> Online estimates are indicative only. Final quotes reflect aircraft availability, ferry positioning, taxes (GST), landing/handling charges, and operator confirmation.</li>
                        <li><strong>Payment Process:</strong> 100% advance payment (or the milestone schedule in your approved quotation) is collected via authorized PCI-DSS compliant payment gateways or direct bank transfer after operator approval.</li>
                        <li><strong>Weather &amp; Clearances:</strong> All flights remain subject to operator approval, daylight VFR rules, weather conditions, ATC slots, and required landing permissions.</li>
                    </ul>
                    <div class="cta-row">
                        <a class="btn btn-outline btn-sm" href="{{ route('terms') }}">Terms &amp; Conditions</a>
                        <a class="btn btn-outline btn-sm" href="{{ route('terms') }}#cancellation-refund">Cancellation &amp; Refund Policy</a>
                        <a class="btn btn-outline btn-sm" href="{{ route('privacy') }}">Privacy Policy</a>
                    </div>
                </article>
            </div>

            <article class="card">
                <h2>Gurugram Office &amp; Direct Contact Details</h2>
                <div class="contact-panel">
                    <div><strong>Company:</strong> JSR Aviation Private Limited</div>
                    <div><strong>Office Address:</strong> Unit No. 309, 3rd Floor, Tower-A of Eleven Bay (former SAS Tower), Support Area, Medicity, Sector-38, Gurgaon 122001, Haryana, India</div>
                    <div><strong>Email:</strong> <a href="mailto:info@jsraviation.co.in">info@jsraviation.co.in</a></div>
                    <div><strong>Phone / WhatsApp:</strong> <a href="tel:+918595941674">+91 8595941674</a> · <a href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer">Chat on WhatsApp</a></div>
                </div>
                <div class="cta-row">
                    <a class="btn btn-primary" href="{{ route('flights.create') }}">Get Instant Route Estimate →</a>
                    <a class="btn btn-outline" href="{{ route('packages.index') }}">Explore Charter Packages</a>
                    <a class="btn btn-whatsapp" href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer">WhatsApp Operations Desk</a>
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
            <p style="font-size: 12px; margin: 6px 0 0;">All flights are operated by DGCA-approved independent Non-Scheduled Operator Permit (NSOP) carriers.</p>
        </div>
    </footer>
    @include('partials.mobile-cta-bar')
</body>
</html>
