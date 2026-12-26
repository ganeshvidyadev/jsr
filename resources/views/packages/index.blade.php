<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <title>Helicopter Packages | JSR AVIATION</title>
    @include('partials.seo-head', [
        'title' => 'Helicopter Charter Packages | JSR Aviation India',
        'description' => 'Explore curated helicopter charter packages by JSR Aviation: Char Dham Yatra, Wedding Flower Varsha and Dulha/Dulhan Royal Entry, Executive Travel, and Election Campaign Flying across India.',
        'keywords' => 'Char Dham helicopter package, wedding helicopter package India, corporate helicopter charter, election campaign helicopter, JSR Aviation packages',
        'canonical' => route('packages.index'),
        'schema' => [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    'name' => 'Helicopter Charter Packages | JSR Aviation',
                    'url' => route('packages.index'),
                    'description' => 'Curated helicopter charter packages across India operated by DGCA-approved NSOP carriers.',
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
                            'name' => 'Helicopter Charter Packages',
                            'item' => route('packages.index'),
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
            --blue-hover: #1d4ed8;
            --sky-tint: #f0f7ff;
            --sky-card: #f8fafc;
            --ink: #0f172a;
            --text-secondary: #334155;
            --muted: #64748b;
            --light: #f8fafc;
            --white: #ffffff;
            --line: #e2e8f0;
            --shadow-sm: 0 1px 3px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 10px 25px -5px rgb(15 23 42 / 0.08);
            --radius-md: 12px;
            --radius-lg: 20px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: var(--ink);
            background: #ffffff;
            line-height: 1.6;
        }
        a { color: inherit; text-decoration: none; }
        .container { width: min(1280px, calc(100% - 48px)); margin-inline: auto; }
        
        .site-header {
            position: sticky;
            top: 0;
            z-index: 40;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--line);
        }
        .header-inner {
            height: 84px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-size: 20px;
            font-weight: 800;
            color: var(--navy);
        }
        .brand-tag {
            font-size: 11px;
            color: var(--muted);
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            display: block;
            margin-top: -2px;
        }
        .navigation {
            display: flex;
            align-items: center;
            gap: 28px;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-secondary);
        }
        .navigation a:hover { color: var(--blue); }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-radius: 9999px;
            padding: 10px 22px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            white-space: nowrap;
        }
        .btn-primary { background: var(--navy); color: #fff; border: 1px solid transparent; }
        .btn-primary:hover { background: var(--blue); }
        .btn-outline { background: #fff; border: 1px solid var(--line); color: var(--navy); }
        .btn-outline:hover { background: var(--light); }
        .btn-sm { padding: 8px 16px; font-size: 13px; }

        .page-hero {
            background: linear-gradient(180deg, #f0f7ff 0%, #ffffff 100%);
            padding: 60px 0 40px;
            text-align: center;
            border-bottom: 1px solid var(--line);
        }
        .badge {
            display: inline-block;
            background: #dbeafe;
            color: var(--blue);
            font-size: 12px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 9999px;
            margin-bottom: 16px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        h1 {
            font-size: clamp(32px, 3.8vw, 48px);
            font-weight: 800;
            letter-spacing: -0.03em;
            color: var(--navy);
            margin: 0 0 16px;
        }
        .hero-desc {
            max-width: 680px;
            margin: 0 auto;
            color: var(--text-secondary);
            font-size: 16px;
        }

        .packages-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr));
            gap: 32px;
            padding: 60px 0 100px;
        }
        .package-card {
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: var(--radius-lg);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: var(--shadow-sm);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .package-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }
        .package-image {
            height: 220px;
            width: 100%;
            object-fit: cover;
            background: #cbd5e1;
        }
        .package-body {
            padding: 28px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }
        .package-tag {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--blue);
            margin-bottom: 6px;
        }
        .package-title {
            font-size: 20px;
            font-weight: 800;
            color: var(--navy);
            margin: 0 0 12px;
            letter-spacing: -0.02em;
        }
        .package-desc {
            font-size: 14px;
            color: var(--text-secondary);
            margin: 0 0 20px;
            line-height: 1.6;
        }
        .package-highlights {
            background: var(--light);
            border: 1px solid #f1f5f9;
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 24px;
            font-size: 13px;
        }
        .highlight-row {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            border-bottom: 1px dashed var(--line);
        }
        .highlight-row:last-child { border-bottom: none; }
        .highlight-label { color: var(--muted); }
        .highlight-value { font-weight: 600; color: var(--navy); text-align: right; }

        .price-section {
            margin-top: auto;
            border-top: 1px solid var(--line);
            padding-top: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .price-amount {
            font-size: 22px;
            font-weight: 800;
            color: var(--navy);
        }
        .price-note {
            font-size: 11.5px;
            color: var(--muted);
            display: block;
        }

        .alert-banner {
            background: #fffbeb;
            border: 1px solid #fef3c7;
            color: #92400e;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 12px;
            margin-top: 16px;
            line-height: 1.4;
        }

        footer {
            background: #f8fafc;
            border-top: 1px solid var(--line);
            padding: 48px 0;
            text-align: center;
            font-size: 13px;
            color: var(--muted);
        }

        @media (max-width: 768px) {
            .container { width: calc(100% - 32px); }
            .header-inner { height: auto; padding: 14px 0; flex-direction: column; gap: 12px; }
            .navigation { flex-wrap: wrap; justify-content: center; gap: 14px; font-size: 13px; }
            .page-hero { padding: 36px 0 28px; }
            .packages-grid { grid-template-columns: 1fr; gap: 20px; padding: 32px 0 64px; }
            .package-body { padding: 20px; }
            .price-section { flex-wrap: wrap; gap: 12px; }
            .highlight-row { flex-wrap: wrap; gap: 4px 12px; }
            .highlight-value { text-align: left; }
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
                <a href="{{ route('packages.index') }}" style="font-weight: 700; color: var(--blue);">Packages</a>
                <a href="{{ route('about') }}">About Us</a>
                <a href="{{ url('/') }}#services">Services</a>
                <a href="{{ url('/') }}#safety">Safety &amp; DGCA</a>
                <a href="{{ route('flights.create') }}">Get a Quote</a>
            </nav>

            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; justify-content: center;">
                <a class="btn btn-outline btn-sm" href="tel:+918595941674">Call Now</a>
                <a class="btn btn-sm" style="background: #166534; color: #fff;" href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                @auth
                    <a class="btn btn-outline btn-sm" href="{{ route('customer.orders.index') }}">My Orders</a>
                @else
                    <a class="btn btn-outline btn-sm" href="{{ route('login.otp') }}">Sign In</a>
                @endauth
                <a class="btn btn-primary btn-sm" href="{{ route('flights.create') }}">Instant Quote →</a>
            </div>
        </div>
    </header>

    <main>
        <section class="page-hero">
            <div class="container">
                <span class="badge">Curated Aerial Experiences</span>
                <h1>Helicopter Charter Packages</h1>
                <p class="hero-desc">
                    Sacred pilgrimages, royal wedding flower showers, corporate travel, and political tour flying. Coordinated with independent DGCA-approved NSOP carriers and subject to operator approval, weather and required clearances.
                </p>
                <div style="max-width: 920px; margin: 22px auto 0; background: #ffffff; border: 1px solid #bfdbfe; border-left: 4px solid var(--blue); border-radius: 12px; padding: 14px 18px; text-align: left; font-size: 13px; color: var(--text-secondary); line-height: 1.55;">
                    <strong style="color: var(--navy);">Indicative estimate only.</strong> Final quotation is subject to operator confirmation, aircraft availability, route, positioning and applicable charges. Key pricing factors include aircraft type, flying time, ferry positioning, applicable taxes (GST), landing/parking charges, crew expenses and operator availability. Local permission expenses (DM/SDM, police, fire NOC) are excluded unless expressly stated.
                </div>
            </div>
        </section>

        <section class="container">
            <div class="packages-grid">
                @forelse($packages as $pkg)
                    <article class="package-card">
                        <img src="{{ $pkg->featured_image ?? 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=1200&q=80' }}" alt="{{ $pkg->name }}" loading="lazy" class="package-image">
                        <div class="package-body">
                            <span class="package-tag">{{ str($pkg->package_type)->replace('_', ' ')->title() }}</span>
                            <h2 class="package-title">{{ $pkg->name }}</h2>
                            <p class="package-desc">{{ $pkg->description }}</p>

                            <div class="package-highlights">
                                @if($pkg->package_type === 'chardham_yatra')
                                    <div class="highlight-row">
                                        <span class="highlight-label">Starting Origin</span>
                                        <span class="highlight-value">Delhi Airport / Dehradun</span>
                                    </div>
                                    <div class="highlight-row">
                                        <span class="highlight-label">Yamunotri Drop-Off</span>
                                        <span class="highlight-value">Kharsali Helipad</span>
                                    </div>
                                    <div class="highlight-row">
                                        <span class="highlight-label">Gangotri Drop-Off</span>
                                        <span class="highlight-value">Harsil / Jhalla Helipad</span>
                                    </div>
                                    <div class="highlight-row">
                                        <span class="highlight-label">Kedarnath Drop-Off</span>
                                        <span class="highlight-value">Kedarnath (Valley Shuttle)</span>
                                    </div>
                                    <div class="highlight-row">
                                        <span class="highlight-label">Badrinath Drop-Off</span>
                                        <span class="highlight-value">Badrinath Helipad</span>
                                    </div>
                                    <div class="highlight-row">
                                        <span class="highlight-label">Return Leg</span>
                                        <span class="highlight-value">Return New Delhi</span>
                                    </div>
                                @elseif($pkg->package_type === 'wedding_entry')
                                    <div class="highlight-row">
                                        <span class="highlight-label">Nearest Helipads</span>
                                        <span class="highlight-value">New Delhi, Lucknow, Noida, Mumbai, Chandigarh</span>
                                    </div>
                                    <div class="highlight-row">
                                        <span class="highlight-label">Destination</span>
                                        <span class="highlight-value">Actual Marriage Venue</span>
                                    </div>
                                    <div class="highlight-row">
                                        <span class="highlight-label">Return</span>
                                        <span class="highlight-value">Return to Base Helipad</span>
                                    </div>
                                @else
                                    <div class="highlight-row">
                                        <span class="highlight-label">Service Bases</span>
                                        <span class="highlight-value">{{ implode(', ', $pkg->available_helipads ?? ['Pan-India Bases']) }}</span>
                                    </div>
                                    <div class="highlight-row">
                                        <span class="highlight-label">Pricing Model</span>
                                        <span class="highlight-value">{{ str($pkg->pricing_model)->replace('_', ' ')->title() }}</span>
                                    </div>
                                @endif
                            </div>

                            @if($pkg->location_permission_note)
                                <div class="alert-banner">
                                    <strong>Important Note:</strong> {{ $pkg->location_permission_note }}
                                </div>
                            @endif

                            <div class="price-section" style="gap: 10px; flex-wrap: wrap;">
                                <div>
                                    <div class="price-amount" style="font-size: 16px;">
                                        Get Custom Quote
                                    </div>
                                    <span class="price-note">
                                        @if($pkg->package_type === 'wedding_entry')
                                            Indicative only · Base → Venue → Base
                                        @elseif($pkg->package_type === 'chardham_yatra')
                                            Indicative only · Approx. {{ number_format((float) $pkg->total_flight_hours, 1) }} Flight Hrs
                                        @else
                                            Indicative only · Based on aircraft &amp; route
                                        @endif
                                    </span>
                                </div>

                                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                    <a href="{{ route('flights.create', ['package' => $pkg->slug]) }}" class="btn btn-outline btn-sm">
                                        Route Quote
                                    </a>
                                    <a href="{{ route('packages.show', $pkg->slug) }}" class="btn btn-primary btn-sm">
                                        Get Custom Quote →
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                @empty
                    <p style="grid-column: 1 / -1; text-align: center; color: var(--muted); padding: 48px;">
                        No packages currently listed. Please check back shortly or request a bespoke quotation.
                    </p>
                @endforelse
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>© {{ date('Y') }} JSR AVIATION Private Charter Network. All rights reserved.</p>
            <p style="font-size: 12px; margin-top: 6px;">All flights operated by DGCA-approved independent Non-Scheduled Air Transport Operators.</p>
            <p style="font-size: 12.5px; margin-top: 10px; display: flex; justify-content: center; gap: 18px; flex-wrap: wrap;">
                <a href="{{ route('about') }}">About Us</a>
                <a href="{{ route('terms') }}">Terms &amp; Conditions</a>
                <a href="{{ route('terms') }}#cancellation-refund">Cancellation &amp; Refunds</a>
                <a href="{{ route('privacy') }}">Privacy Policy</a>
            </p>
        </div>
    </footer>
    @include('partials.mobile-cta-bar')
</body>
</html>
