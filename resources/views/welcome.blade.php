<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <meta name="description" content="JSR Aviation — India's premier helicopter charter brokerage marketplace. Verified DGCA operators, instant air-distance quotations, corporate mobility, wedding entries, and pilgrimage flights.">
    <title>JSR Aviation | Your journey. Above everything.</title>
    <style>
        :root {
            --navy: #0b2e4f;
            --deep: #08243e;
            --blue: #1e40af;
            --blue-hover: #1d4ed8;
            --sky-tint: #f0f7ff;
            --sky-card: #f8fafc;
            --gold: #b48c36;
            --gold-hover: #c99e42;
            --gold-light: #fbf7ee;
            --ink: #0f172a;
            --text-secondary: #334155;
            --muted: #64748b;
            --light: #f8fafc;
            --white: #ffffff;
            --line: #e2e8f0;
            --line-subtle: #edf2f7;
            --shadow-sm: 0 1px 3px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 10px 25px -5px rgb(15 23 42 / 0.08);
            --shadow-lg: 0 20px 35px -10px rgb(15 23 42 / 0.12);
            --radius-md: 12px;
            --radius-lg: 20px;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; scroll-padding-top: 30px; }
        body {
            margin: 0;
            font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: var(--ink);
            background: var(--white);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        a { color: inherit; text-decoration: none; }
        button, input, select { font: inherit; }
        :focus-visible { outline: 3px solid var(--blue); outline-offset: 3px; }

        .container {
            width: min(1280px, calc(100% - 48px));
            margin-inline: auto;
        }
        .skip-link {
            position: absolute;
            top: 10px;
            left: 10px;
            transform: translateY(-160%);
            z-index: 100;
            background: var(--navy);
            color: var(--white);
            padding: 12px 18px;
            border-radius: 6px;
            font-weight: 600;
        }
        .skip-link:focus { transform: none; }

        /* Navigation Header */
        .site-header {
            position: sticky;
            top: 0;
            z-index: 40;
            background: rgba(255, 255, 255, 0.95);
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
            letter-spacing: -0.02em;
            font-weight: 800;
            color: var(--navy);
        }
        .brand-mark {
            display: inline-grid;
            place-items: center;
            background: var(--navy);
            color: #ffffff;
            width: 36px;
            height: 36px;
            border-radius: 9px;
            font-size: 18px;
            line-height: 1;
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
        .navigation a:hover {
            color: var(--blue);
        }
        .nav-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Button Components */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: 1px solid transparent;
            border-radius: 9999px;
            padding: 12px 24px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            white-space: nowrap;
        }
        .btn:hover {
            transform: translateY(-1px);
            text-decoration: none;
        }
        .btn-primary {
            background: var(--navy);
            color: var(--white);
            box-shadow: 0 4px 12px rgba(11, 46, 79, 0.2);
        }
        .btn-primary:hover {
            background: var(--deep);
            color: var(--white);
        }
        .btn-blue {
            background: var(--blue);
            color: var(--white);
            box-shadow: 0 4px 12px rgba(30, 64, 175, 0.2);
        }
        .btn-blue:hover {
            background: var(--blue-hover);
            color: var(--white);
        }
        .btn-gold {
            background: var(--gold);
            color: var(--white);
            box-shadow: 0 4px 12px rgba(180, 140, 54, 0.25);
        }
        .btn-gold:hover {
            background: var(--gold-hover);
            color: var(--white);
        }
        .btn-outline {
            border-color: var(--line);
            color: var(--navy);
            background: var(--white);
        }
        .btn-outline:hover {
            background: var(--light);
            border-color: #cbd5e1;
        }
        .btn-sm {
            padding: 9px 18px;
            font-size: 12.5px;
        }

        /* Hero Section */
        .hero-section {
            background: linear-gradient(180deg, #f0f7ff 0%, #ffffff 100%);
            padding-top: 48px;
            padding-bottom: 72px;
            border-bottom: 1px solid var(--line);
        }
        .hero {
            display: grid;
            grid-template-columns: 1.15fr 0.95fr;
            gap: 60px;
            align-items: center;
        }
        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-transform: uppercase;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.1em;
            color: var(--blue);
            background: #dbeafe;
            padding: 5px 12px;
            border-radius: 9999px;
            margin: 0 0 20px;
        }
        h1 {
            font-size: clamp(38px, 4.4vw, 62px);
            font-weight: 800;
            line-height: 1.08;
            letter-spacing: -0.035em;
            color: var(--navy);
            margin: 0 0 20px;
        }
        .hero-description {
            color: var(--text-secondary);
            font-size: 17px;
            line-height: 1.65;
            margin: 0 0 28px;
            max-width: 580px;
        }
        .hero-features {
            display: grid;
            gap: 12px;
            margin-bottom: 32px;
        }
        .hero-feature-item {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-secondary);
        }
        .hero-feature-icon {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #dbeafe;
            color: var(--blue);
            display: grid;
            place-items: center;
            font-size: 12px;
            flex-shrink: 0;
        }
        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
        }

        /* Hero Quote Widget Card */
        .quote-card {
            background: var(--white);
            border: 1px solid var(--line);
            border-radius: var(--radius-lg);
            padding: 36px;
            box-shadow: var(--shadow-lg);
            position: relative;
        }
        .quote-card-badge {
            position: absolute;
            top: -12px;
            right: 28px;
            background: var(--gold);
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            padding: 5px 14px;
            border-radius: 9999px;
        }
        .quote-card h2 {
            font-size: 22px;
            font-weight: 700;
            letter-spacing: -0.025em;
            color: var(--navy);
            margin: 0 0 8px;
        }
        .quote-card p.subtitle {
            font-size: 13.5px;
            color: var(--muted);
            margin: 0 0 24px;
            line-height: 1.5;
        }
        .quote-fields {
            display: grid;
            gap: 16px;
        }
        .quote-field {
            background: var(--light);
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 10px 16px;
            transition: border-color 0.15s ease;
        }
        .quote-field:focus-within {
            border-color: var(--blue);
            background: var(--white);
        }
        .quote-field label {
            display: block;
            font-size: 10px;
            letter-spacing: 0.08em;
            color: var(--muted);
            text-transform: uppercase;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .quote-field input, .quote-field select {
            width: 100%;
            border: 0;
            background: transparent;
            color: var(--navy);
            font-size: 14px;
            font-weight: 600;
            outline: none;
            padding: 0;
        }
        .quote-submit {
            width: 100%;
            background: var(--navy);
            color: var(--white);
            border: 0;
            border-radius: 10px;
            padding: 16px;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.02em;
            margin-top: 18px;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .quote-submit:hover {
            background: var(--deep);
        }
        .quote-card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid var(--line);
            font-size: 12px;
            color: var(--muted);
        }

        /* Trust Strip */
        .trust-strip {
            background: var(--white);
            border-bottom: 1px solid var(--line);
            padding: 36px 0;
        }
        .trust-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 32px;
        }
        .trust-item {
            display: flex;
            align-items: flex-start;
            gap: 14px;
        }
        .trust-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--sky-tint);
            color: var(--blue);
            display: grid;
            place-items: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        .trust-item strong {
            display: block;
            font-size: 15px;
            color: var(--navy);
            margin-bottom: 3px;
        }
        .trust-item span {
            font-size: 12.5px;
            color: var(--muted);
            line-height: 1.4;
        }

        /* Sections Common */
        .section-block {
            padding: 88px 0;
        }
        .section-block.bg-light {
            background: var(--light);
        }
        .section-heading {
            text-align: center;
            margin: 0 auto 56px;
            max-width: 720px;
        }
        h2.section-title {
            font-size: clamp(30px, 3.2vw, 42px);
            font-weight: 800;
            letter-spacing: -0.03em;
            color: var(--navy);
            margin: 0 0 16px;
            line-height: 1.15;
        }
        .section-subtitle {
            color: var(--muted);
            font-size: 16px;
            line-height: 1.65;
            margin: 0;
        }

        /* Verified Fleet Showcase Grid */
        .fleet-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 28px;
        }
        .fleet-card {
            background: var(--white);
            border: 1px solid var(--line);
            border-radius: var(--radius-lg);
            padding: 28px;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .fleet-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }
        .fleet-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }
        .fleet-model {
            font-size: 20px;
            font-weight: 700;
            color: var(--navy);
            letter-spacing: -0.02em;
            margin: 0 0 4px;
        }
        .fleet-type-badge {
            font-size: 11px;
            color: var(--blue);
            background: #eff6ff;
            padding: 4px 10px;
            border-radius: 9999px;
            font-weight: 600;
            border: 1px solid #bfdbfe;
        }
        .fleet-specs {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            background: var(--light);
            border-radius: 10px;
            padding: 16px;
            margin: 16px 0;
            font-size: 13px;
        }
        .fleet-spec-item span {
            display: block;
            font-size: 10.5px;
            text-transform: uppercase;
            color: var(--muted);
            font-weight: 600;
            letter-spacing: 0.05em;
        }
        .fleet-spec-item strong {
            color: var(--navy);
            font-size: 14px;
        }
        .fleet-rate {
            margin-top: auto;
            padding-top: 16px;
            border-top: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .fleet-price {
            font-size: 16px;
            font-weight: 700;
            color: var(--navy);
        }
        .fleet-price span {
            font-size: 11.5px;
            color: var(--muted);
            font-weight: 400;
        }

        /* Services Grid */
        .service-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 24px;
        }
        .service-card {
            background: var(--white);
            border: 1px solid var(--line);
            border-radius: var(--radius-lg);
            padding: 32px;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            position: relative;
            transition: all 0.2s ease;
        }
        .service-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            border-color: #cbd5e1;
        }
        .service-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: #eff6ff;
            color: var(--blue);
            display: grid;
            place-items: center;
            font-size: 22px;
            margin-bottom: 22px;
        }
        .service-number {
            position: absolute;
            top: 32px;
            right: 32px;
            font-size: 12px;
            font-weight: 700;
            color: var(--muted);
            letter-spacing: 0.05em;
        }
        .service-card h3 {
            font-size: 20px;
            font-weight: 700;
            color: var(--navy);
            letter-spacing: -0.02em;
            margin: 0 0 12px;
        }
        .service-card p {
            font-size: 14px;
            color: var(--text-secondary);
            line-height: 1.65;
            margin: 0 0 24px;
        }
        .service-link {
            margin-top: auto;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            font-weight: 600;
            color: var(--blue);
        }
        .service-link:hover {
            text-decoration: underline;
        }

        /* Process Steps */
        .process-section {
            background: #ffffff;
            border-block: 1px solid var(--line);
            padding: 88px 0;
        }
        .steps-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
            position: relative;
        }
        .step-card {
            background: var(--light);
            border: 1px solid var(--line);
            border-radius: var(--radius-lg);
            padding: 32px 24px;
            position: relative;
            display: flex;
            flex-direction: column;
        }
        .step-number-tag {
            font-size: 12px;
            font-weight: 800;
            color: var(--blue);
            background: #dbeafe;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            margin-bottom: 20px;
        }
        .step-card h3 {
            font-size: 18px;
            font-weight: 700;
            color: var(--navy);
            margin: 0 0 12px;
            letter-spacing: -0.015em;
        }
        .step-card p {
            font-size: 13.5px;
            color: var(--text-secondary);
            line-height: 1.65;
            margin: 0;
        }
        .process-note-banner {
            margin-top: 40px;
            background: var(--sky-tint);
            border: 1px solid #bfdbfe;
            border-radius: 12px;
            padding: 16px 24px;
            text-align: center;
            font-size: 13.5px;
            color: #1e40af;
        }

        /* Corridors Grid */
        .corridors-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }
        .corridor-item {
            background: var(--white);
            border: 1px solid var(--line);
            border-radius: var(--radius-md);
            padding: 20px;
            box-shadow: var(--shadow-sm);
        }
        .corridor-region {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--blue);
            margin-bottom: 6px;
        }
        .corridor-route {
            font-size: 15px;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 4px;
        }
        .corridor-time {
            font-size: 12.5px;
            color: var(--muted);
        }

        /* Safety Grid */
        .safety-grid {
            display: grid;
            grid-template-columns: 1fr 1.1fr;
            gap: 60px;
            align-items: center;
        }
        .safety-card-list {
            display: grid;
            gap: 16px;
        }
        .safety-card {
            background: var(--white);
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 22px;
            display: flex;
            gap: 18px;
            box-shadow: var(--shadow-sm);
        }
        .safety-check {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #ecfdf5;
            color: #059669;
            display: grid;
            place-items: center;
            font-size: 14px;
            font-weight: 700;
            flex-shrink: 0;
            border: 1px solid #a7f3d0;
        }
        .safety-card h3 {
            font-size: 15px;
            font-weight: 700;
            color: var(--navy);
            margin: 0 0 6px;
        }
        .safety-card p {
            font-size: 13px;
            color: var(--text-secondary);
            line-height: 1.6;
            margin: 0;
        }

        /* Closing Banner */
        .closing-banner {
            background: linear-gradient(135deg, #0b2e4f 0%, #17426c 100%);
            color: var(--white);
            border-radius: 24px;
            padding: 64px 40px;
            text-align: center;
            margin-bottom: 80px;
            box-shadow: var(--shadow-lg);
        }
        .closing-banner h2 {
            font-size: clamp(28px, 3.5vw, 44px);
            font-weight: 800;
            letter-spacing: -0.03em;
            margin: 0 0 16px;
            color: #ffffff;
        }
        .closing-banner p {
            font-size: 16px;
            color: #cbd5e1;
            max-width: 620px;
            margin: 0 auto 32px;
            line-height: 1.65;
        }
        .closing-actions {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 16px;
        }

        /* Site Footer */
        .site-footer {
            background: var(--light);
            border-top: 1px solid var(--line);
            padding: 64px 0 40px;
        }
        .footer-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr 1fr 1.2fr;
            gap: 40px;
            margin-bottom: 48px;
        }
        .footer-brand {
            font-size: 18px;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 12px;
            display: inline-block;
        }
        .footer-col h4 {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--muted);
            margin: 0 0 16px;
        }
        .footer-col ul {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            gap: 10px;
            font-size: 13.5px;
            color: var(--text-secondary);
        }
        .footer-col a:hover {
            color: var(--blue);
        }
        .footer-bottom {
            padding-top: 28px;
            border-top: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: var(--muted);
            flex-wrap: wrap;
            gap: 16px;
        }

        @media (max-width: 1024px) {
            .hero { grid-template-columns: 1fr; gap: 40px; }
            .trust-grid { grid-template-columns: repeat(2, 1fr); }
            .steps-grid { grid-template-columns: repeat(2, 1fr); }
            .safety-grid { grid-template-columns: 1fr; }
            .footer-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 680px) {
            .container { width: calc(100% - 32px); }
            .header-inner { height: auto; padding: 16px 0; flex-direction: column; gap: 14px; }
            .navigation { flex-wrap: wrap; justify-content: center; gap: 16px; font-size: 13px; }
            .trust-grid { grid-template-columns: 1fr; }
            .steps-grid { grid-template-columns: 1fr; }
            .quote-card { padding: 24px; }
            .footer-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <a class="skip-link" href="#main">Skip to main content</a>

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
                <a href="{{ route('packages.index') }}" style="font-weight: 700; color: var(--blue);">Packages</a>
                <a href="#services">Services</a>
                <a href="#fleet">Verified Fleet</a>
                <a href="#how-it-works">How It Works</a>
                <a href="#service-areas">Service Areas</a>
                <a href="#safety">Safety & DGCA</a>
                <a href="{{ route('charter-request.create') }}">Bespoke Request</a>
            </nav>

            <div class="nav-actions">
                @auth
                    <a class="btn btn-outline btn-sm" href="{{ route('customer.orders.index') }}">
                        My Orders
                    </a>
                @else
                    <a class="btn btn-outline btn-sm" href="{{ route('login.otp') }}">
                        Sign In (OTP)
                    </a>
                @endauth
                <a class="btn btn-primary btn-sm" href="{{ route('flights.create') }}">
                    Instant Quote →
                </a>
            </div>
        </div>
    </header>

    <main id="main">
        <!-- Hero Section -->
        <section class="hero-section" aria-labelledby="hero-title">
            <div class="container hero">
                <div class="hero-copy">
                    <div class="eyebrow">
                        <span>🚁</span> Premier Helicopter Charter Marketplace · India
                    </div>
                    <h1 id="hero-title">Your journey.<br>Above everything.</h1>
                    <p class="hero-description">
                        Private helicopter charter, corporate executive travel and bespoke aerial experiences across India. Matched with verified DGCA operators and coordinated end to end by our flight operations desk.
                    </p>

                    <div class="hero-features">
                        <div class="hero-feature-item">
                            <span class="hero-feature-icon">✓</span>
                            <span><strong>100% DGCA-Verified Operators</strong> with Non-Scheduled Operator Permits (NSOP)</span>
                        </div>
                        <div class="hero-feature-item">
                            <span class="hero-feature-icon">✓</span>
                            <span><strong>Air-Distance Calculations</strong> based on flight hours, not distorted road distances</span>
                        </div>
                        <div class="hero-feature-item">
                            <span class="hero-feature-icon">✓</span>
                            <span><strong>Two-Stage Confirmation</strong> ensuring operational clearance before flight commitment</span>
                        </div>
                    </div>

                    <div class="hero-actions">
                        <a class="btn btn-primary" href="{{ route('flights.create') }}">
                            Calculate Instant Estimate →
                        </a>
                        <a class="btn btn-outline" href="#fleet">
                            Explore Aircraft Fleet
                        </a>
                    </div>
                </div>

                <!-- Instant Journey Planner Card -->
                <form class="quote-card" id="quote" action="{{ route('charter-request.create') }}" method="GET">
                    <span class="quote-card-badge">Instant Route Planner</span>
                    <h2>Where would you like to fly?</h2>
                    <p class="subtitle">Tell us your route and travel dates. Our charter team will match suitable aircraft immediately.</p>

                    <div class="quote-fields">
                        <div class="quote-field">
                            <label for="origin">Flying From (City / Helipad / Airport)</label>
                            <input id="origin" name="origin" data-helipad-search data-target-id="origin_location_id" autocomplete="off" placeholder="Search helipad, airport or city (e.g. Rohini, Mumbai, Kedarnath)" maxlength="150" required value="{{ request('origin') }}">
                            <input type="hidden" id="origin_location_id" name="origin_location_id" value="{{ request('origin_location_id') }}">
                        </div>

                        <div class="quote-field">
                            <label for="destination">Flying To (Destination)</label>
                            <input id="destination" name="destination" data-helipad-search data-target-id="destination_location_id" autocomplete="off" placeholder="Search destination helipad or city (e.g. Jaipur, Badrinath, Goa)" maxlength="150" required value="{{ request('destination') }}">
                            <input type="hidden" id="destination_location_id" name="destination_location_id" value="{{ request('destination_location_id') }}">
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                            <div class="quote-field">
                                <label for="departure_date">Travel Date</label>
                                <input id="departure_date" name="departure_date" type="date" min="{{ now()->toDateString() }}" required value="{{ request('departure_date', now()->addDays(2)->toDateString()) }}">
                            </div>

                            <div class="quote-field">
                                <label for="passengers">Passengers</label>
                                <select id="passengers" name="passengers">
                                    @foreach(range(1, 16) as $count)
                                        <option value="{{ $count }}" @selected($count === 4)>{{ $count }} {{ $count === 1 ? 'Passenger' : 'Passengers' }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <button class="quote-submit" type="submit">
                        GET HELICOPTER OPTIONS →
                    </button>

                    <div class="quote-card-footer">
                        <span>Air-distance estimates · Verified aircraft</span>
                        <a href="{{ route('flights.create') }}" style="color: var(--blue); font-weight: 600;">
                            Online Calculator ↗
                        </a>
                    </div>
                </form>
            </div>
        </section>

        <!-- Trust Indicators Strip -->
        <section class="trust-strip" aria-label="Trust and compliance pillars">
            <div class="container trust-grid">
                <div class="trust-item">
                    <div class="trust-icon">🛡️</div>
                    <div>
                        <strong>Verified NSOP Operators</strong>
                        <span>DGCA Air Operator Certificate and aircraft maintenance logs audited internally.</span>
                    </div>
                </div>

                <div class="trust-item">
                    <div class="trust-icon">⏱️</div>
                    <div>
                        <strong>Real Flight-Time Billing</strong>
                        <span>Hourly rates computed strictly from cruise speed & nautical distance. No hidden multipliers.</span>
                    </div>
                </div>

                <div class="trust-item">
                    <div class="trust-icon">📍</div>
                    <div>
                        <strong>Pan-India Helipad Network</strong>
                        <span>Direct access to civil airports, approved helipads, and private landing clearances.</span>
                    </div>
                </div>

                <div class="trust-item">
                    <div class="trust-icon">🔒</div>
                    <div>
                        <strong>Safe Escrow Booking</strong>
                        <span>Payment held in escrow until final operator operational clearance is issued.</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Verified Fleet Showcase Section -->
        <section class="section-block bg-light" id="fleet">
            <div class="container">
                <div class="section-heading">
                    <div class="eyebrow">Verified Supplier Fleet</div>
                    <h2 class="section-title">A helicopter for every mission</h2>
                    <p class="section-subtitle">
                        From agile single-engine utility helicopters for mountain pilgrimage shrines to executive twin-engine aircraft with air conditioning and dual pilots.
                    </p>
                </div>

                <div class="fleet-grid">
                    @forelse($featuredAircraft as $aircraft)
                    <article class="fleet-card">
                        <div class="fleet-card-header">
                            <div>
                                <h3 class="fleet-model">{{ $aircraft->type->name ?? 'Charter Helicopter' }}</h3>
                                <div class="muted" style="font-size: 12.5px;">Operator: {{ $aircraft->operator->company_name ?? 'Verified Partner' }}</div>
                            </div>
                            <span class="fleet-type-badge">{{ $aircraft->passenger_capacity }} Seats</span>
                        </div>

                        <div class="fleet-specs">
                            <div class="fleet-spec-item">
                                <span>Max Passengers</span>
                                <strong>{{ $aircraft->passenger_capacity }} Pax</strong>
                            </div>
                            <div class="fleet-spec-item">
                                <span>Cruise Speed</span>
                                <strong>{{ $aircraft->cruise_speed_kmh ? $aircraft->cruise_speed_kmh.' km/h' : '220 km/h' }}</strong>
                            </div>
                            <div class="fleet-spec-item">
                                <span>Max Range</span>
                                <strong>{{ $aircraft->range_km ? $aircraft->range_km.' km' : '650 km' }}</strong>
                            </div>
                            <div class="fleet-spec-item">
                                <span>Base Station</span>
                                <strong>{{ $aircraft->base->city ?? $aircraft->base_location ?? 'Delhi NCR' }}</strong>
                            </div>
                        </div>

                        <p style="font-size: 13px; color: var(--muted); margin: 0 0 16px; line-height: 1.6;">
                            {{ $aircraft->description ?: 'Verified twin or turbine helicopter configured for passenger comfort, mountain operations, and VIP transfer.' }}
                        </p>

                        <div class="fleet-rate">
                            <div class="fleet-price">
                                @if($aircraft->hourly_price)
                                    INR {{ number_format((float) $aircraft->hourly_price) }} <span>/ flight hr</span>
                                @else
                                    Custom Charter Rate
                                @endif
                            </div>
                            <a class="btn btn-outline btn-sm" href="{{ route('flights.create', ['aircraft_id' => $aircraft->id]) }}">
                                Estimate Flight →
                            </a>
                        </div>
                    </article>
                    @empty
                    <!-- Fallback default aircraft cards if database seed not populated -->
                    @foreach([
                        ['Airbus H125 (AS350 B3)', 'Single Engine Turbine', '5-6', '240 km/h', '630 km', 'High-altitude mountain specialist, ideal for Kedarnath and Chardham.'],
                        ['Bell 407', 'Single Engine Turbine', '6', '245 km/h', '600 km', 'Spacious executive club seating, smooth flight profile for business and weddings.'],
                        ['Agusta A109 / AW109', 'Twin Engine VIP', '6', '285 km/h', '950 km', 'Twin-engine speed and safety, air-conditioned executive cabin with dual pilots.'],
                        ['Sikorsky S-76', 'Heavy Twin Engine', '12', '285 km/h', '760 km', 'Full VIP airliner comfort for corporate delegations and luxury family transfers.']
                    ] as [$model, $category, $seats, $speed, $range, $desc])
                    <article class="fleet-card">
                        <div class="fleet-card-header">
                            <div>
                                <h3 class="fleet-model">{{ $model }}</h3>
                                <div class="muted" style="font-size: 12.5px;">{{ $category }}</div>
                            </div>
                            <span class="fleet-type-badge">{{ $seats }} Seats</span>
                        </div>
                        <div class="fleet-specs">
                            <div class="fleet-spec-item"><span>Passenger Capacity</span><strong>{{ $seats }} Pax</strong></div>
                            <div class="fleet-spec-item"><span>Cruise Speed</span><strong>{{ $speed }}</strong></div>
                            <div class="fleet-spec-item"><span>Range</span><strong>{{ $range }}</strong></div>
                            <div class="fleet-spec-item"><span>Base Network</span><strong>Pan-India</strong></div>
                        </div>
                        <p style="font-size: 13px; color: var(--muted); margin: 0 0 16px;">{{ $desc }}</p>
                        <div class="fleet-rate">
                            <div class="fleet-price">Verified Operator Rates</div>
                            <a class="btn btn-outline btn-sm" href="{{ route('flights.create') }}">Get Quote →</a>
                        </div>
                    </article>
                    @endforeach
                    @endforelse
                </div>
            </div>
        </section>

        <!-- Curated Helicopter Packages Showcase Section -->
        <section class="section-block" id="packages" style="background: var(--light); border-block: 1px solid var(--line);">
            <div class="container">
                <div class="section-heading">
                    <div class="eyebrow">Curated Aerial Missions</div>
                    <h2 class="section-title">Popular Helicopter Charter Packages</h2>
                    <p class="section-subtitle">
                        Fixed-rate sacred pilgrimages, royal wedding flower showers, VIP corporate travel, and political tour flying with guaranteed aircraft clearance.
                    </p>
                </div>

                <div class="fleet-grid">
                    @forelse($packages as $pkg)
                        <article class="fleet-card" style="padding: 0; overflow: hidden;">
                            <img src="{{ $pkg->featured_image ?? 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=1200&q=80' }}" alt="{{ $pkg->name }}" style="height: 180px; width: 100%; object-fit: cover;">
                            <div style="padding: 24px; display: flex; flex-direction: column; flex-grow: 1;">
                                <div class="fleet-card-header">
                                    <div>
                                        <h3 class="fleet-model" style="font-size: 18px;">{{ $pkg->name }}</h3>
                                        <div class="muted" style="font-size: 12px;">{{ str($pkg->package_type)->replace('_', ' ')->title() }}</div>
                                    </div>
                                    <span class="fleet-type-badge">{{ number_format((float) $pkg->total_flight_hours, 1) }} hrs</span>
                                </div>
                                <p style="font-size: 13px; color: var(--text-secondary); margin: 0 0 16px; line-height: 1.5; flex-grow: 1;">
                                    {{ Str::limit($pkg->description, 130) }}
                                </p>
                                @if($pkg->package_type === 'wedding_entry')
                                    <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 8px 12px; font-size: 11px; color: #92400e; margin-bottom: 14px;">
                                        ⚠️ Note: Location permission expenses excluded from price.
                                    </div>
                                @endif
                                <div class="fleet-rate" style="margin-top: auto; padding-top: 14px; border-top: 1px solid var(--line); display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <div style="font-size: 11px; color: var(--muted); text-transform: uppercase; font-weight: 600;">Package Price</div>
                                        <div style="font-size: 18px; font-weight: 800; color: var(--navy);">
                                            @if($pkg->package_type === 'wedding_entry')
                                                ₹{{ number_format((float) $pkg->display_hourly_price, 0) }}<span style="font-size: 12px; font-weight: 500; color: var(--muted);">/hr</span>
                                            @elseif($pkg->pricing_model === 'per_hour')
                                                ₹{{ number_format((float) $pkg->display_hourly_price, 0) }}<span style="font-size: 12px; font-weight: 500; color: var(--muted);">/hr</span>
                                            @else
                                                ₹{{ number_format((float) $pkg->display_total_price, 0) }}
                                            @endif
                                        </div>
                                    </div>
                                    <a class="btn btn-primary btn-sm" href="{{ route('packages.show', $pkg->slug) }}">Book Package →</a>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div style="grid-column: 1 / -1; text-align: center; padding: 32px;" class="muted">
                            Explore our packages on the dedicated packages page.
                        </div>
                    @endforelse
                </div>

                <div style="text-align: center; margin-top: 40px;">
                    <a class="btn btn-outline" href="{{ route('packages.index') }}">
                        View All Packages & Custom Aerial Missions →
                    </a>
                </div>
            </div>
        </section>

        <!-- Aviation Services Showcase Section -->
        <section class="section-block" id="services">
            <div class="container">
                <div class="section-heading">
                    <div class="eyebrow">Comprehensive Charter Capabilities</div>
                    <h2 class="section-title">Private Air Mobility Across India</h2>
                    <p class="section-subtitle">
                        Whether arriving in style for life's most memorable milestone, expediting crucial boardroom business, or seeking spiritual serenity in the Himalayas.
                    </p>
                </div>

                <div class="service-grid">
                    @foreach([
                        ['Private Charter', 'Point-to-point intercity charters tailored to your schedule. Fly direct between private helipads, airports, and private estates without traffic delays.', '🚁', '01'],
                        ['Corporate Mobility', 'Time-critical business transfers, multi-city board meetings, remote industrial site surveys, and factory visits across India with guaranteed confidentiality.', '💼', '02'],
                        ['Wedding Helicopter Flights', 'Majestic bride and groom entrances, flower petal drops, VIP family shuttles, and memorable aerial photography for your wedding celebrations.', '💍', '03'],
                        ['Pilgrimage & Sacred Shrines', 'Dedicated charter services to sacred destinations including Kedarnath, Badrinath, Chardham Yatra, Vaishno Devi, Shirdi, and Tirupati with priority ground handling.', '🛕', '04'],
                        ['Luxury Escapes & Tourism', 'Panoramic aerial tours, private fly-ins to remote heritage palaces, tiger reserve luxury lodges, and secluded island destinations.', '🌄', '05'],
                        ['Aerial Survey & Specialist Missions', 'Authorized aerial filming mounts, power line and pipeline inspection, GIS topographical surveys, and specialist logistics operations.', '📷', '06']
                    ] as [$title, $description, $icon, $number])
                    <article class="service-card">
                        <div class="service-icon-box">{{ $icon }}</div>
                        <span class="service-number">{{ $number }}</span>
                        <h3>{{ $title }}</h3>
                        <p>{{ $description }}</p>
                        <a class="service-link" href="{{ route('charter-request.create') }}">
                            Request this service <span aria-hidden="true">→</span>
                        </a>
                    </article>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- 4-Step Booking Process Section -->
        <section class="process-section" id="how-it-works">
            <div class="container">
                <div class="section-heading">
                    <div class="eyebrow">End-to-End Coordination</div>
                    <h2 class="section-title">From Request to Rotors-Up in 4 Steps</h2>
                    <p class="section-subtitle">
                        Our transparent brokerage process combines intelligent air-distance calculations with strict operator verification and operational safeguards.
                    </p>
                </div>

                <div class="steps-grid">
                    <div class="step-card">
                        <div class="step-number-tag">1</div>
                        <h3>Route & Air Estimate</h3>
                        <p>Enter your origin, destination, dates, and passengers. Our system computes actual air distance and initial billable flight hours.</p>
                    </div>

                    <div class="step-card">
                        <div class="step-number-tag">2</div>
                        <h3>Operator Review</h3>
                        <p>Our operations desk dispatches your request to verified NSOP operators in the sector to inspect aircraft availability and positioning fees.</p>
                    </div>

                    <div class="step-card">
                        <div class="step-number-tag">3</div>
                        <h3>Confirmed Quotation</h3>
                        <p>Receive an operator-confirmed final quotation with transparent line items: flight hours, ferry positioning, landing/parking, and taxes.</p>
                    </div>

                    <div class="step-card">
                        <div class="step-number-tag">4</div>
                        <h3>Flight Clearance Pack</h3>
                        <p>Upon payment verification, the operator confirms operational feasibility and issues passenger manifests, crew contacts, and boarding instructions.</p>
                    </div>
                </div>

                <div class="process-note-banner">
                    💡 <strong>Operational Note:</strong> Air distance determines expected flight hours; billing is based on verified flight time and aircraft minimums, not crude road kilometers. Non-airport landing sites require local administration and police permissions.
                </div>
            </div>
        </section>

        <!-- Popular Indian Service Corridors -->
        <section class="section-block bg-light" id="service-areas">
            <div class="container">
                <div class="section-heading">
                    <div class="eyebrow">Strategic Corridors</div>
                    <h2 class="section-title">Popular Helicopter Routes in India</h2>
                    <p class="section-subtitle">
                        Connecting India’s key metropolitan centers with remote heritage palaces, industrial belts, and pilgrimage shrines.
                    </p>
                </div>

                <div class="corridors-grid">
                    <div class="corridor-item">
                        <div class="corridor-region">North India Corridor</div>
                        <div class="corridor-route">Delhi NCR ↔ Jaipur</div>
                        <div class="corridor-time">Approx. 55-65 mins flight time · Executive & Wedding</div>
                    </div>

                    <div class="corridor-item">
                        <div class="corridor-region">Himalayan Corridor</div>
                        <div class="corridor-route">Dehradun ↔ Kedarnath / Chardham</div>
                        <div class="corridor-time">Approx. 40 mins flight time · Same-day Darshan</div>
                    </div>

                    <div class="corridor-item">
                        <div class="corridor-region">Western Business Hub</div>
                        <div class="corridor-route">Mumbai ↔ Pune / Shirdi</div>
                        <div class="corridor-time">Approx. 35-50 mins flight time · Corporate & Pilgrimage</div>
                    </div>

                    <div class="corridor-item">
                        <div class="corridor-region">Southern Gateway</div>
                        <div class="corridor-route">Bengaluru ↔ Coorg / Kabini</div>
                        <div class="corridor-time">Approx. 60-70 mins flight time · Luxury Retreat Fly-in</div>
                    </div>

                    <div class="corridor-item">
                        <div class="corridor-region">Heritage & Tourism</div>
                        <div class="corridor-route">Jaipur ↔ Udaipur / Jodhpur</div>
                        <div class="corridor-time">Approx. 65-80 mins flight time · Royal Palace Transfers</div>
                    </div>

                    <div class="corridor-item">
                        <div class="corridor-region">Coastal Express</div>
                        <div class="corridor-route">Mumbai / Goa ↔ Sindhudurg</div>
                        <div class="corridor-time">Approx. 45-60 mins flight time · Coastal Resort Transfer</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Safety, Trust & DGCA Compliance Section -->
        <section class="section-block" id="safety">
            <div class="container safety-grid">
                <div>
                    <div class="eyebrow">Trust & Compliance</div>
                    <h2 class="section-title">The calm behind every complex flight.</h2>
                    <p class="section-subtitle" style="text-align: left; margin-bottom: 24px;">
                        Aviation charters demand absolute adherence to safety protocols. As an independent brokerage, JSR Aviation enforces thorough vetting of all aircraft operators, flight crew credentials, and regulatory permits.
                    </p>
                    <a class="btn btn-primary" href="{{ route('charter-request.create') }}">
                        Speak with a Charter Specialist →
                    </a>
                </div>

                <div class="safety-card-list">
                    <div class="safety-card">
                        <span class="safety-check">✓</span>
                        <div>
                            <h3>Audited Operator Network</h3>
                            <p>Every operator must maintain an active Non-Scheduled Operator Permit (NSOP) from the Directorate General of Civil Aviation (DGCA).</p>
                        </div>
                    </div>

                    <div class="safety-card">
                        <span class="safety-check">✓</span>
                        <div>
                            <h3>Transparent Costing</h3>
                            <p>No hidden positioning surcharges. Every quotation clearly details base flying charges, ferry positioning, handling, landing fees, and taxes.</p>
                        </div>
                    </div>

                    <div class="safety-card">
                        <span class="safety-check">✓</span>
                        <div>
                            <h3>Helipad & Site Inspection Protocols</h3>
                            <p>For private weddings and industrial lands, our partners coordinate required No-Objection Certificates (NOC) and local administrative clearance.</p>
                        </div>
                    </div>

                    <div class="safety-card">
                        <span class="safety-check">✓</span>
                        <div>
                            <h3>Dedicated Operations Concierge</h3>
                            <p>Your dedicated flight coordinator oversees slot coordination, passenger manifests, weather tracking, and ground transport seamlessly.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Closing Call-to-Action Card -->
        <section class="container" id="about">
            <div class="closing-banner">
                <div class="eyebrow" style="background: rgba(255,255,255,0.15); color: #ffffff;">Ready for rotors-up?</div>
                <h2>Tell us where. We’ll make the sky simpler.</h2>
                <p>
                    Share your route and travel requirements. We’ll calculate an instant flight-time estimate and coordinate verified aircraft options with leading operators across India.
                </p>
                <div class="closing-actions">
                    <a class="btn btn-gold" href="{{ route('flights.create') }}">
                        Start Online Flight Estimate →
                    </a>
                    <a class="btn btn-outline" style="background: transparent; color: #ffffff; border-color: rgba(255,255,255,0.4);" href="{{ route('charter-request.create') }}">
                        Submit Bespoke Enquiry
                    </a>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <a class="footer-brand" href="{{ url('/') }}" style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">
                        <img src="{{ asset('images/logo-transparent.png') }}" alt="JSR Aviation Logo" style="height: 44px; width: auto; max-width: 130px; object-fit: contain;">
                        <span>JSR AVIATION</span>
                    </a>
                    <p style="font-size: 13.5px; color: var(--muted); line-height: 1.6; max-width: 320px;">
                        India’s premier helicopter brokerage and charter marketplace. Thoughtfully connecting private travelers, corporations, and event planners with verified helicopter operators.
                    </p>
                </div>

                <div class="footer-col">
                    <h4>Aviation Services</h4>
                    <ul>
                        <li><a href="#services">Private Charter</a></li>
                        <li><a href="#services">Corporate Mobility</a></li>
                        <li><a href="#services">Wedding Helicopters</a></li>
                        <li><a href="#services">Chardham & Pilgrimage</a></li>
                        <li><a href="#services">Aerial Survey & Filming</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Platform & Fleet</h4>
                    <ul>
                        <li><a href="#fleet">Verified Helicopter Fleet</a></li>
                        <li><a href="#how-it-works">How It Works</a></li>
                        <li><a href="#safety">Safety & DGCA Standards</a></li>
                        <li><a href="{{ route('flights.create') }}">Instant Online Estimate</a></li>
                        <li><a href="{{ route('charter-request.create') }}">Bespoke Charter Form</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Staff & Operator Access</h4>
                    <ul>
                        <li><a href="{{ route('login') }}">Operations Staff Sign In</a></li>
                        <li><a href="{{ route('login') }}">Operator Portal Access</a></li>
                        <li><a href="#safety">DGCA Operator Compliance</a></li>
                    </ul>
                    <div style="margin-top: 16px; font-size: 12px; color: var(--muted); line-height: 1.6;">
                        Flight Operations Desk:<br>
                        <strong style="color: var(--ink);">jsraviation85@gmail.com</strong><br>
                        <span>+91 8595941674</span><br>
                        <span>Unit No. 309, 3rd Floor, Tower-A of Eleven Bay (former SAS Tower), Support Area, Medicity, Sector-38, Gurgaon 122001</span>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <div>
                    © {{ now()->year }} JSR Aviation. All rights reserved.
                </div>
                <div style="font-size: 11px; color: var(--muted); max-width: 580px; text-align: right;">
                    Disclaimer: JSR Aviation operates as an aviation brokerage and charter arranger. All flights are operated by DGCA-approved independent Non-Scheduled Operators (NSOP). All flights remain subject to weather conditions, daylight hours, air traffic clearances, and site landing permissions.
                </div>
            </div>
        </div>
    </footer>
    @include('partials.helipad-autocomplete')
</body>
</html>
