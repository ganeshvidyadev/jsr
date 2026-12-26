<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <title>@yield('title', 'Legal') | JSR Aviation</title>
    @include('partials.seo-head', [
        'title' => htmlspecialchars_decode(trim(View::yieldContent('title', 'Legal')), ENT_QUOTES).' | JSR Aviation',
        'description' => htmlspecialchars_decode(trim(View::yieldContent('meta_description', 'Official legal policies for JSR Aviation Private Limited (jsraviation.co.in).')), ENT_QUOTES),
        'keywords' => htmlspecialchars_decode(trim(View::yieldContent('meta_keywords', 'JSR Aviation terms and conditions, JSR Aviation privacy policy, charter booking policy India')), ENT_QUOTES),
        'canonical' => trim(View::yieldContent('canonical', url()->current())),
    ])
    <style>
        :root {
            --navy: #0b2e4f;
            --blue: #1e40af;
            --blue-hover: #1d4ed8;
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
            background: #f8fafc;
            line-height: 1.7;
        }
        a { color: var(--blue); text-decoration: none; }
        a:hover { text-decoration: underline; }
        .container { width: min(1160px, calc(100% - 48px)); margin-inline: auto; }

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
            text-decoration: none;
        }
        .brand:hover { text-decoration: none; }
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
        .navigation a { color: inherit; }
        .navigation a:hover { color: var(--blue); text-decoration: none; }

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
        .btn:hover { text-decoration: none; }
        .btn-primary { background: var(--navy); color: #fff; border: 1px solid transparent; }
        .btn-primary:hover { background: var(--blue); }
        .btn-outline { background: #fff; border: 1px solid var(--line); color: var(--navy); }
        .btn-outline:hover { background: var(--light); }
        .btn-sm { padding: 8px 16px; font-size: 13px; }

        .page-hero {
            background: linear-gradient(180deg, #f0f7ff 0%, #ffffff 100%);
            padding: 52px 0 36px;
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
            margin-bottom: 14px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        h1 {
            font-size: clamp(28px, 3.6vw, 42px);
            font-weight: 800;
            letter-spacing: -0.03em;
            color: var(--navy);
            margin: 0 0 12px;
            line-height: 1.2;
        }
        .hero-meta {
            color: var(--muted);
            font-size: 14px;
            margin: 0;
        }

        .legal-wrap {
            padding: 40px 0 80px;
        }
        .legal-card {
            background: var(--white);
            border: 1px solid var(--line);
            border-radius: var(--radius-lg);
            padding: 40px 44px;
            box-shadow: var(--shadow-sm);
        }
        .legal-card h2 {
            font-size: 20px;
            font-weight: 700;
            color: var(--navy);
            margin: 32px 0 12px;
            padding-top: 24px;
            border-top: 1px solid var(--line);
        }
        .legal-card h2:first-child {
            margin-top: 0;
            padding-top: 0;
            border-top: none;
        }
        .legal-card p {
            margin: 0 0 14px;
            color: var(--text-secondary);
            font-size: 15px;
        }
        .legal-card ul {
            margin: 0 0 18px;
            padding-left: 22px;
            color: var(--text-secondary);
            font-size: 15px;
        }
        .legal-card li {
            margin-bottom: 10px;
        }
        .legal-card strong {
            color: var(--ink);
        }
        .contact-box {
            margin-top: 16px;
            padding: 20px 24px;
            background: var(--sky-tint);
            border: 1px solid #bfdbfe;
            border-radius: var(--radius-md);
            font-size: 14.5px;
            color: var(--text-secondary);
        }
        .legal-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }

        footer {
            background: #ffffff;
            border-top: 1px solid var(--line);
            padding: 36px 0;
            text-align: center;
            font-size: 13px;
            color: var(--muted);
        }
        .footer-links {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 18px;
            margin-bottom: 12px;
            font-weight: 500;
        }

        @media (max-width: 768px) {
            .container { width: calc(100% - 32px); }
            .header-inner { height: auto; padding: 14px 0; flex-direction: column; gap: 12px; }
            .navigation { flex-wrap: wrap; justify-content: center; gap: 14px; font-size: 13px; }
            .legal-card { padding: 24px 20px; }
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
                <a href="{{ route('terms') }}" @if(request()->routeIs('terms')) style="font-weight: 700; color: var(--blue);" @endif>Terms &amp; Conditions</a>
                <a href="{{ route('privacy') }}" @if(request()->routeIs('privacy')) style="font-weight: 700; color: var(--blue);" @endif>Privacy Policy</a>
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
                <span class="badge">@yield('badge', 'Legal & Compliance')</span>
                <h1>@yield('heading')</h1>
                <p class="hero-meta">@yield('subheading')</p>
                <div class="legal-tabs">
                    <a href="{{ route('terms') }}" class="btn btn-sm {{ request()->routeIs('terms') ? 'btn-primary' : 'btn-outline' }}">Terms &amp; Conditions</a>
                    <a href="{{ route('privacy') }}" class="btn btn-sm {{ request()->routeIs('privacy') ? 'btn-primary' : 'btn-outline' }}">Privacy Policy</a>
                </div>
            </div>
        </section>

        <section class="container legal-wrap">
            <article class="legal-card">
                @yield('content')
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
