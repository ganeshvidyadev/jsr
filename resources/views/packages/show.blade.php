<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <title>{{ $package->name }} | JSR AVIATION</title>
    @include('partials.seo-head', [
        'title' => $package->name . ' | JSR Aviation',
        'description' => \Illuminate\Support\Str::limit(strip_tags((string) ($package->description ?: 'Book ' . $package->name . ' helicopter charter package with DGCA-approved NSOP operators via JSR Aviation.')), 160),
        'keywords' => $package->name . ', helicopter charter package India, JSR Aviation, DGCA NSOP helicopter booking',
        'canonical' => route('packages.show', $package->slug),
        'ogImage' => $package->featured_image ?: asset('images/logo.png'),
        'schema' => [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Service',
                    'name' => $package->name,
                    'description' => strip_tags((string) $package->description),
                    'url' => route('packages.show', $package->slug),
                    'provider' => [
                        '@type' => 'Organization',
                        'name' => 'JSR Aviation Private Limited',
                        'url' => url('/'),
                    ],
                    'areaServed' => 'IN',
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
                            'name' => 'Packages',
                            'item' => route('packages.index'),
                        ],
                        [
                            '@type' => 'ListItem',
                            'position' => 3,
                            'name' => $package->name,
                            'item' => route('packages.show', $package->slug),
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
        .btn-primary { background: var(--navy); color: #fff; border: 1px solid transparent; width: 100%; border-radius: 10px; padding: 14px 24px; font-size: 15px; font-weight: 700; }
        .btn-primary:hover { background: var(--blue); }
        .btn-outline { background: #fff; border: 1px solid var(--line); color: var(--navy); }
        .btn-sm { padding: 8px 16px; font-size: 13px; }

        .layout-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 48px;
            padding: 48px 0 80px;
            align-items: start;
        }

        .hero-banner {
            background: linear-gradient(180deg, #f0f7ff 0%, #ffffff 100%);
            border-bottom: 1px solid var(--line);
            padding: 40px 0;
        }
        .badge {
            display: inline-block;
            background: #dbeafe;
            color: var(--blue);
            font-size: 12px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 9999px;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        h1 {
            font-size: clamp(28px, 3.2vw, 42px);
            font-weight: 800;
            letter-spacing: -0.03em;
            color: var(--navy);
            margin: 0 0 12px;
        }

        /* Timeline & Legs */
        .card {
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: var(--radius-lg);
            padding: 32px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 28px;
        }
        .card h2 {
            font-size: 18px;
            font-weight: 700;
            color: var(--navy);
            margin: 0 0 18px;
            letter-spacing: -0.015em;
        }
        .timeline {
            display: grid;
            gap: 16px;
            position: relative;
            padding-left: 12px;
        }
        .timeline-item {
            display: flex;
            gap: 16px;
            position: relative;
        }
        .timeline-badge {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #eff6ff;
            color: var(--blue);
            border: 2px solid #bfdbfe;
            display: grid;
            place-items: center;
            font-size: 13px;
            font-weight: 700;
            flex-shrink: 0;
            z-index: 2;
        }
        .timeline-content {
            flex-grow: 1;
            padding-bottom: 8px;
        }
        .timeline-title {
            font-size: 14px;
            font-weight: 700;
            color: var(--navy);
            margin: 0 0 2px;
        }
        .timeline-location {
            font-size: 13.5px;
            color: var(--text-secondary);
        }

        .disclaimer-box {
            background: #fffbeb;
            border: 1.5px solid #fde68a;
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 24px;
            color: #92400e;
            font-size: 13px;
            line-height: 1.55;
        }
        .disclaimer-box strong { color: #78350f; }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .metric-cell {
            background: var(--light);
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 16px;
            text-align: center;
        }
        .metric-label { font-size: 12px; color: var(--muted); text-transform: uppercase; font-weight: 600; }
        .metric-val { font-size: 20px; font-weight: 800; color: var(--navy); margin-top: 4px; }

        /* Booking Form */
        .form-card {
            background: #ffffff;
            border: 2px solid #bfdbfe;
            border-radius: var(--radius-lg);
            padding: 32px;
            box-shadow: var(--shadow-md);
            position: sticky;
            top: 104px;
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--navy);
            margin-bottom: 6px;
        }
        .form-control {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid var(--line);
            border-radius: 8px;
            font-size: 14px;
            background: #ffffff;
            color: var(--ink);
        }
        .form-control:focus {
            border-color: var(--blue);
            outline: none;
            box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.15);
        }
        .price-summary-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            padding: 18px;
            margin: 20px 0;
            text-align: center;
        }
        .price-summary-title { font-size: 12px; font-weight: 600; text-transform: uppercase; color: #166534; }
        .price-summary-value { font-size: 28px; font-weight: 800; color: #15803d; margin: 4px 0; }
        .price-summary-note { font-size: 11.5px; color: #15803d; }

        @media (max-width: 900px) {
            .layout-grid { grid-template-columns: 1fr; gap: 28px; padding: 32px 0 56px; }
            .form-card { position: static; }
        }
        @media (max-width: 680px) {
            .container { width: calc(100% - 32px); }
            .header-inner { height: auto; padding: 14px 0; flex-direction: column; gap: 12px; }
            .navigation { flex-wrap: wrap; justify-content: center; gap: 14px; font-size: 13px; }
            .hero-banner { padding: 28px 0; }
            .metrics-grid { grid-template-columns: 1fr; gap: 10px; }
            .card, .form-card { padding: 20px; }
            .form-row-2 { grid-template-columns: 1fr !important; }
            .heli-option { flex-wrap: wrap; gap: 10px; }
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
                <a class="btn btn-primary btn-sm" style="width: auto; padding: 8px 16px;" href="{{ route('flights.create', ['package' => $package->slug]) }}">Instant Quote →</a>
            </div>
        </div>
    </header>

    <main>
        <section class="hero-banner">
            <div class="container">
                <span class="badge">{{ str($package->package_type)->replace('_', ' ')->title() }}</span>
                <h1>{{ $package->name }}</h1>
                <p style="color: var(--text-secondary); max-width: 720px; margin: 0; font-size: 16px;">
                    {{ $package->description }}
                </p>
                @if($package->featured_image)
                    <div style="margin-top: 22px;">
                        <img src="{{ $package->featured_image }}" alt="{{ $package->name }}" style="width: 100%; max-height: 320px; object-fit: cover; border-radius: 16px; border: 1px solid var(--line);">
                    </div>
                @endif
            </div>
        </section>

        <div class="container">
            <div class="layout-grid">
                <!-- Left Column: Itinerary, Helicopters, Rules -->
                <div>
                    <!-- Package Rates Overview -->
                    <div class="metrics-grid">
                        <div class="metric-cell">
                            <div class="metric-label">Pricing</div>
                            <div class="metric-val" style="font-size: 16px;">Get Custom Quote</div>
                        </div>
                        <div class="metric-cell">
                            <div class="metric-label">Flying Hours</div>
                            <div class="metric-val" id="display-hours">{{ number_format((float) $package->total_flight_hours, 1) }} hrs</div>
                        </div>
                        <div class="metric-cell">
                            <div class="metric-label">Package Estimate</div>
                            <div class="metric-val" style="font-size: 16px;">Get Custom Quote</div>
                        </div>
                    </div>

                    @if($package->package_type === 'wedding_entry')
                        <div class="disclaimer-box">
                            <strong>⚠️ MANDATORY EVENT NOTICE:</strong><br>
                            Location permission expenses (District Magistrate clearance, Sub-Divisional Magistrate NOC, Local Police NOC, Fire Brigade clearance, ground helipad fencing, and soil compaction testing) are <strong>STRICTLY EXCLUDED</strong> from this flight quotation. Permissions must be arranged prior to aircraft dispatch.
                        </div>
                    @elseif($package->location_permission_note)
                        <div class="disclaimer-box">
                            <strong>Notice:</strong> {{ $package->location_permission_note }}
                        </div>
                    @endif

                    <!-- Flight Itinerary / Route Steps -->
                    <section class="card">
                        <h2>
                            @if($package->package_type === 'chardham_yatra')
                                Char Dham Multi-Dropoff Itinerary & Shrines
                            @elseif($package->package_type === 'wedding_entry')
                                Flight Path: Base Helipad → Venue → Base
                            @else
                                Planned Flight Route & Drop-Offs
                            @endif
                        </h2>

                        <div class="timeline">
                            @if($package->package_type === 'chardham_yatra')
                                <div class="timeline-item">
                                    <div class="timeline-badge">1</div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">Starting From Origin</div>
                                        <div class="timeline-location">Delhi Airport / Dehradun Sahastradhara Helipad</div>
                                    </div>
                                </div>
                                <div class="timeline-item">
                                    <div class="timeline-badge">2</div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">Yamunotri Shrine Drop-Off</div>
                                        <div class="timeline-location">Kharsali Helipad (Ground transfer to temple)</div>
                                    </div>
                                </div>
                                <div class="timeline-item">
                                    <div class="timeline-badge">3</div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">Gangotri Shrine Drop-Off</div>
                                        <div class="timeline-location">Harsil / Jhalla Helipad</div>
                                    </div>
                                </div>
                                <div class="timeline-item">
                                    <div class="timeline-badge">4</div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">Kedarnath Shrine Drop-Off</div>
                                        <div class="timeline-location">Kedarnath Helipad (via dedicated Valley Shuttles)</div>
                                    </div>
                                </div>
                                <div class="timeline-item">
                                    <div class="timeline-badge">5</div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">Badrinath Shrine Drop-Off</div>
                                        <div class="timeline-location">Badrinath Helipad (Priority VIP Darshan)</div>
                                    </div>
                                </div>
                                <div class="timeline-item">
                                    <div class="timeline-badge">6</div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">Return Journey</div>
                                        <div class="timeline-location">Return to New Delhi Airport / Dehradun Base</div>
                                    </div>
                                </div>
                            @elseif($package->package_type === 'wedding_entry')
                                <div class="timeline-item">
                                    <div class="timeline-badge">1</div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">Nearest Base Helipad Pickup</div>
                                        <div class="timeline-location">New Delhi, Lucknow, Noida, Mumbai, or Chandigarh</div>
                                    </div>
                                </div>
                                <div class="timeline-item">
                                    <div class="timeline-badge">2</div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">Actual Marriage Venue Landing & Flower Varsha</div>
                                        <div class="timeline-location">Client Venue (Google Maps verified ground)</div>
                                    </div>
                                </div>
                                <div class="timeline-item">
                                    <div class="timeline-badge">3</div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">Return Ferry to Pickup Base</div>
                                        <div class="timeline-location">Helicopter returns to originating base helipad</div>
                                    </div>
                                </div>
                            @else
                                @foreach($package->itinerary_legs ?? [] as $leg)
                                    <div class="timeline-item">
                                        <div class="timeline-badge">{{ $leg['leg'] ?? $loop->iteration }}</div>
                                        <div class="timeline-content">
                                            <div class="timeline-title">{{ $leg['name'] ?? 'Route Leg' }}</div>
                                            <div class="timeline-location">{{ $leg['location'] ?? 'Scheduled Location' }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </section>

                    <!-- Aircraft Options -->
                    <section class="card">
                        <h2>Available Helicopters for this Package</h2>
                        <p style="font-size: 13.5px; color: var(--muted); margin: 0 0 16px;">
                            Select a helicopter model to update hourly rates and seating capacity for your booking.
                        </p>

                        <div style="display: grid; gap: 12px;">
                            <label class="heli-option" style="border: 2px solid #bfdbfe; border-radius: 10px; padding: 14px; display: flex; justify-content: space-between; align-items: center; cursor: pointer; background: #f0f7ff;">
                                <div>
                                    <div style="font-weight: 700; color: var(--navy);">Standard Package Assigned Helicopter</div>
                                    <div style="font-size: 12.5px; color: var(--muted);">Airbus H125 / Bell 407 (5–6 Pax Capacity)</div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-weight: 700; font-size: 13px; color: var(--blue);">Get Custom Quote</div>
                                    <input type="radio" name="aircraft_option" value="" checked onchange="selectHelicopter('')">
                                </div>
                            </label>

                            @foreach($availableHelicopters as $heli)
                                @php
                                    $heliName = trim((string) ($heli->type?->name ?? $heli->type?->model ?? ''));
                                    $heliReg = trim((string) ($heli->registration_number ?? ''));
                                @endphp
                                @continue($heliName === '')
                                <label class="heli-option" style="border: 1px solid var(--line); border-radius: 10px; padding: 14px; display: flex; justify-content: space-between; align-items: center; cursor: pointer;">
                                    <div>
                                        <div style="font-weight: 700; color: var(--navy);">{{ $heliName }}@if($heliReg !== '') ({{ $heliReg }})@endif</div>
                                        <div style="font-size: 12.5px; color: var(--muted);">Base: {{ $heli->base?->name ?? $heli->base_location ?? 'Regional Base' }} · {{ $heli->passenger_capacity ?? 5 }} Pax</div>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-weight: 700; font-size: 13px; color: var(--navy);">Get Custom Quote</div>
                                        <input type="radio" name="aircraft_option" value="{{ $heli->id }}" onchange="selectHelicopter('{{ $heli->id }}')">
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </section>

                    <!-- Inclusions & Exclusions -->
                    @if($package->inclusions || $package->exclusions)
                        <section class="card">
                            <h2>Operational Scope & Inclusions</h2>
                            @if($package->inclusions)
                                <h3 style="font-size: 14px; color: #166534; margin: 12px 0 6px;">Included in Charter:</h3>
                                <div style="white-space: pre-line; font-size: 13.5px; color: var(--text-secondary); margin-bottom: 16px;">{{ $package->inclusions }}</div>
                            @endif
                            @if($package->exclusions)
                                <h3 style="font-size: 14px; color: #991b1b; margin: 12px 0 6px;">Excluded / Client Scope:</h3>
                                <div style="white-space: pre-line; font-size: 13.5px; color: var(--text-secondary);">{{ $package->exclusions }}</div>
                            @endif
                        </section>
                    @endif
                </div>

                <!-- Right Column: Direct Booking Form -->
                <div>
                    <div class="form-card">
                        <h2 style="font-size: 20px; font-weight: 800; color: var(--navy); margin: 0 0 4px;">
                            Book This Helicopter Package
                        </h2>
                        <p style="font-size: 13px; color: var(--muted); margin: 0 0 14px;">
                            Request sent to verified DGCA NSOP operator operations desk. Response time depends on aircraft availability, route checks, and required clearances.
                        </p>
                        <div style="margin-bottom: 16px; padding: 10px 12px; border-radius: 8px; background: #eff6ff; border: 1px solid #bfdbfe; font-size: 12px; color: var(--text-secondary); line-height: 1.5;">
                            <strong style="color: var(--navy);">Indicative estimate only.</strong> Final quotation is subject to operator confirmation, aircraft availability, route, positioning, applicable taxes (GST), landing/parking charges, and separate local permission fees where applicable.
                        </div>

                        @if($errors->any())
                            <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px; border-radius: 8px; font-size: 13px; margin-bottom: 16px;">
                                <ul style="margin: 0; padding-left: 18px;">
                                    @foreach($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('packages.book', $package) }}" id="package-booking-form">
                            @csrf
                            <input type="hidden" name="aircraft_id" id="input_aircraft_id" value="">
                            <input type="hidden" name="estimated_flight_hours" id="input_flight_hours" value="{{ $package->total_flight_hours }}">

                            <div class="form-group">
                                <label class="form-label" for="customer_name">Full Name *</label>
                                <input type="text" name="customer_name" id="customer_name" class="form-control" value="{{ old('customer_name', auth()->user()?->name) }}" required placeholder="e.g. Rahul Sharma">
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="customer_email">Email Address *</label>
                                <input type="email" name="customer_email" id="customer_email" class="form-control" value="{{ old('customer_email', auth()->user()?->email) }}" required placeholder="e.g. rahul@example.com">
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="customer_phone">Phone / WhatsApp *</label>
                                <input type="tel" name="customer_phone" id="customer_phone" class="form-control" value="{{ old('customer_phone') }}" required placeholder="e.g. +91 98765 43210">
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="origin_helipad">
                                    @if($package->package_type === 'wedding_entry')
                                        Nearest Base Helipad *
                                    @else
                                        Pickup / Origin Helipad *
                                    @endif
                                </label>
                                <select name="origin_helipad" id="origin_helipad" class="form-control" required onchange="recalculatePrice()">
                                    @if($package->package_type === 'wedding_entry')
                                        <option value="New Delhi">New Delhi (IGI / Rohini)</option>
                                        <option value="Lucknow">Lucknow (Chaudhary Charan Singh)</option>
                                        <option value="Noida">Noida (Greater Noida Helipad)</option>
                                        <option value="Mumbai">Mumbai (Juhu Aerodrome)</option>
                                        <option value="Chandigarh">Chandigarh Airport</option>
                                        <option value="Jaipur">Jaipur (Sanganer)</option>
                                        <option value="Ahmedabad">Ahmedabad (SVPI)</option>
                                    @elseif($package->package_type === 'chardham_yatra')
                                        <option value="Delhi Airport">Delhi Airport (IGI VIP Terminal)</option>
                                        <option value="Dehradun Sahastradhara">Dehradun Sahastradhara Helipad</option>
                                        <option value="Haridwar">Haridwar Helipad</option>
                                    @else
                                        @foreach($package->available_helipads ?? ['New Delhi', 'Mumbai', 'Bengaluru'] as $h)
                                            <option value="{{ $h }}">{{ $h }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="destination_venue">
                                    @if($package->package_type === 'wedding_entry')
                                        Actual Location / Marriage Venue *
                                    @else
                                        Drop-Off Destination / Itinerary *
                                    @endif
                                </label>
                                <input type="text" name="destination_venue" id="destination_venue" class="form-control" value="{{ old('destination_venue') }}" placeholder="{{ $package->package_type === 'wedding_entry' ? 'Enter Google Maps exact location / Resort name' : 'Destination helipad or multi-drop route' }}" required>
                                @if($package->package_type === 'wedding_entry')
                                    <div style="font-size: 11.5px; color: var(--muted); margin-top: 4px;">
                                        🔍 Search from Google Maps exact coordinates or resort name. Helicopter will ferry: Base Helipad → Venue → Return to Base Helipad.
                                    </div>
                                @endif
                            </div>

                            <div class="form-row-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                                <div class="form-group">
                                    <label class="form-label" for="departure_date">Flying Date *</label>
                                    <input type="date" name="departure_date" id="departure_date" class="form-control" min="{{ date('Y-m-d') }}" value="{{ old('departure_date', date('Y-m-d', strtotime('+3 days'))) }}" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="departure_time">Departure Time (IST)</label>
                                    <input type="time" name="departure_time" id="departure_time" class="form-control" value="{{ old('departure_time', '10:00') }}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="passengers">Number of Passengers *</label>
                                <input type="number" name="passengers" id="passengers" class="form-control" min="1" max="10" value="{{ old('passengers', 4) }}" required>
                            </div>

                            @if($package->package_type === 'wedding_entry' || $package->pricing_model === 'per_hour')
                                <div class="form-group">
                                    <label class="form-label" for="flight_hours_select">Estimated Total Flying Hours (Ferry + Event + Return)</label>
                                    <select id="flight_hours_select" class="form-control" onchange="updateCustomHours(this.value)">
                                        <option value="1.5">1.5 Flying Hours (~100 km round-trip)</option>
                                        <option value="2.0" selected>2.0 Flying Hours (~200 km round-trip)</option>
                                        <option value="2.5">2.5 Flying Hours (~280 km round-trip)</option>
                                        <option value="3.0">3.0 Flying Hours (~350 km round-trip)</option>
                                        <option value="4.0">4.0 Flying Hours (~500 km round-trip)</option>
                                    </select>
                                </div>
                            @endif

                            <div class="form-group">
                                <label class="form-label" for="special_notes">Special Instructions (Optional)</label>
                                <textarea name="special_notes" id="special_notes" rows="2" class="form-control" placeholder="VIP passenger requests, flower shower timing, or ground helipad coordinates..."></textarea>
                            </div>

                            <!-- Quote Summary Box -->
                            <div class="price-summary-box">
                                <div class="price-summary-title">Custom Package Quote</div>
                                <div class="price-summary-value" style="font-size: 22px;">Get Custom Quote</div>
                                <div class="price-summary-note">
                                    Estimated flying time: <span id="calc-hours-label">{{ (float) $package->total_flight_hours }}</span> hrs · Operator confirms final quote
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                Get Custom Quote →
                            </button>
                            <a href="{{ route('flights.create', ['package' => $package->slug]) }}" class="btn btn-outline" style="width: 100%; margin-top: 10px; border-radius: 10px;">
                                Customize Route in Instant Planner →
                            </a>
                        </form>

                        <div style="font-size: 12px; color: var(--muted); margin-top: 16px; text-align: center; line-height: 1.5;">
                            🛡️ <strong>Booking Process:</strong> No payment is collected here. Your request is forwarded to the independent NSOP operator for review. Once approved, you receive a payment link with final pricing and applicable terms. All flights remain subject to operator approval, weather and required clearances.
                        </div>
                        <div style="font-size: 12px; margin-top: 10px; text-align: center; color: var(--muted);">
                            Review <a href="{{ route('terms') }}" style="color: var(--blue); text-decoration: underline;">Terms &amp; Conditions</a> ·
                            <a href="{{ route('terms') }}#cancellation-refund" style="color: var(--blue); text-decoration: underline;">Cancellation &amp; Refund Policy</a>
                        </div>

                        @php
                            $pkgAircraft = $package->aircraft;
                            $pkgTerms = $pkgAircraft?->resolvedBookingTerms() ?? [];
                            $pkgSlabs = $pkgAircraft?->resolvedCancellationSlabs() ?? ($package->operator?->cancellation_slabs ?? []);
                            $pkgCancelPolicy = $pkgAircraft?->resolvedCancellationPolicy() ?? $package->operator?->cancellation_policy;
                        @endphp
                        @if(!empty($pkgTerms) || !empty($pkgSlabs) || filled($pkgCancelPolicy))
                            <div style="margin-top: 18px; padding: 14px 16px; border: 1px solid var(--line); border-radius: 10px; background: var(--sky-card);">
                                @include('partials.booking-terms-and-cancellation', [
                                    'bookingTerms' => $pkgTerms,
                                    'cancellationSlabs' => $pkgSlabs,
                                    'cancellationPolicy' => $pkgCancelPolicy,
                                ])
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function selectHelicopter(aircraftId) {
            document.getElementById('input_aircraft_id').value = aircraftId;
        }

        function updateCustomHours(hours) {
            const parsed = parseFloat(hours);
            document.getElementById('input_flight_hours').value = parsed;
            document.getElementById('display-hours').innerText = parsed.toFixed(1) + ' hrs';
            const hoursLabel = document.getElementById('calc-hours-label');
            if (hoursLabel) hoursLabel.innerText = parsed.toFixed(1);
        }

        function recalculatePrice() {}
    </script>
    @include('partials.mobile-cta-bar', ['quoteUrl' => route('flights.create', ['package' => $package->slug])])
</body>
</html>
