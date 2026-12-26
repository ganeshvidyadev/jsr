<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <title>Helicopter Charter in India | Instant Quote | JSR Aviation</title>
    @include('partials.seo-head', [
        'title' => 'Helicopter Charter in India | Instant Quote | JSR Aviation',
        'description' => 'Plan your private helicopter charter, wedding flight, corporate travel or pilgrimage across India. Get an indicative route estimate and operator-confirmed quote.',
        'keywords' => 'helicopter charter India, private aviation services India, JSR Aviation, private helicopter booking, Char Dham helicopter yatra, wedding helicopter booking, corporate helicopter charter, DGCA NSOP operators, instant helicopter quote',
        'canonical' => url('/'),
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
                    '@type' => 'WebSite',
                    'name' => 'JSR Aviation',
                    'url' => url('/'),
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
                    ],
                ],
            ],
        ],
    ])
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
            overflow-x: hidden;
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
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr));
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
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr));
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

        .hero-tagline {
            font-size: clamp(18px, 2vw, 22px);
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--gold);
            margin: 0 0 12px;
        }
        .indicative-banner {
            margin: 0 auto 32px;
            max-width: 920px;
            background: var(--white);
            border: 1px solid #bfdbfe;
            border-left: 4px solid var(--blue);
            border-radius: 12px;
            padding: 16px 22px;
            font-size: 13.5px;
            color: var(--text-secondary);
            line-height: 1.6;
        }
        .indicative-banner strong { color: var(--navy); }
        .faq-grid {
            max-width: 920px;
            margin: 0 auto;
            display: grid;
            gap: 14px;
        }
        .faq-item {
            background: var(--white);
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 18px 22px;
            box-shadow: var(--shadow-sm);
        }
        .faq-item summary {
            cursor: pointer;
            font-size: 15.5px;
            font-weight: 700;
            color: var(--navy);
            list-style: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .faq-item summary::-webkit-details-marker { display: none; }
        .faq-item summary::after {
            content: '+';
            font-size: 20px;
            font-weight: 600;
            color: var(--blue);
            flex-shrink: 0;
        }
        .faq-item[open] summary::after { content: '−'; }
        .faq-item p {
            margin: 12px 0 0;
            font-size: 14px;
            color: var(--text-secondary);
            line-height: 1.65;
        }
        .corridor-item {
            display: flex;
            flex-direction: column;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .corridor-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            border-color: #93c5fd;
        }
        .corridor-link {
            margin-top: 10px;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--blue);
        }
        .btn-whatsapp {
            background: #166534;
            color: var(--white);
        }
        .btn-whatsapp:hover {
            background: #14532d;
            color: var(--white);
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
            .header-inner { height: auto; padding: 14px 0; flex-direction: column; gap: 12px; }
            .navigation { flex-wrap: wrap; justify-content: center; gap: 14px; font-size: 13px; }
            .nav-actions { flex-wrap: wrap; justify-content: center; }
            .hero-section { padding: 32px 0 48px; }
            .section-block, .process-section { padding: 52px 0; }
            .section-heading { margin-bottom: 32px; }
            .trust-grid { grid-template-columns: 1fr; gap: 20px; }
            .steps-grid { grid-template-columns: 1fr; }
            .fleet-grid, .service-grid, .corridors-grid { grid-template-columns: 1fr; }
            .quote-card { padding: 24px 18px; }
            .quote-row-2 { grid-template-columns: 1fr !important; }
            .service-card, .fleet-card { padding: 22px; }
            .closing-banner { padding: 36px 20px; border-radius: 16px; margin-bottom: 48px; }
            .footer-grid { grid-template-columns: 1fr; gap: 28px; }
            .footer-bottom > div { text-align: left !important; }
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
                <a href="{{ route('about') }}">About Us</a>
                <a href="#services">Services</a>
                <a href="#service-areas">Routes</a>
                <a href="#safety">Safety &amp; DGCA</a>
                <a href="#faqs">FAQs</a>
                <a href="{{ route('flights.create') }}">Get a Quote</a>
            </nav>

            <div class="nav-actions">
                <a class="btn btn-outline btn-sm" href="tel:+918595941674" aria-label="Call JSR Aviation">Call Now</a>
                <a class="btn btn-whatsapp btn-sm" href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                @auth
                    <a class="btn btn-outline btn-sm" href="{{ route('customer.orders.index') }}">
                        My Orders
                    </a>
                @else
                    <a class="btn btn-outline btn-sm" href="{{ route('login.otp') }}">
                        Sign In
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
                        <span>🚁</span> Premier Helicopter Charter Brokerage · India
                    </div>
                    <h1 id="hero-title" style="font-size: clamp(32px, 3.8vw, 52px);">Helicopter Charter &amp; Private Aviation Services in India</h1>
                    <p class="hero-tagline">Your journey. Above everything.</p>
                    <p class="hero-description">
                        Private helicopter charter, wedding flights, corporate executive travel and sacred pilgrimage coordination across India. Matched with verified DGCA NSOP operators and supported end to end by our flight operations desk.
                    </p>

                    <div class="hero-features">
                        <div class="hero-feature-item">
                            <span class="hero-feature-icon">✓</span>
                            <span><strong>DGCA-Verified NSOP Operators</strong> holding valid Non-Scheduled Operator Permits</span>
                        </div>
                        <div class="hero-feature-item">
                            <span class="hero-feature-icon">✓</span>
                            <span><strong>Air-Distance Calculations</strong> based on flight hours, not distorted road distances</span>
                        </div>
                        <div class="hero-feature-item">
                            <span class="hero-feature-icon">✓</span>
                            <span><strong>Two-Stage Confirmation</strong> subject to operator approval, weather and required clearances</span>
                        </div>
                    </div>

                    <div class="hero-actions">
                        <a class="btn btn-primary" href="{{ route('flights.create') }}">
                            Get Instant Quote →
                        </a>
                        <a class="btn btn-outline" href="{{ route('packages.index') }}">
                            Explore Helicopter Packages
                        </a>
                        <a class="btn btn-outline" href="tel:+918595941674">
                            Call +91 8595941674
                        </a>
                        <a class="btn btn-whatsapp" href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer">
                            WhatsApp Desk
                        </a>
                    </div>
                </div>

                <!-- Instant Journey Planner Card -->
                <form class="quote-card" id="quote" action="{{ route('flights.create') }}" method="GET">
                    <span class="quote-card-badge">Instant Route Planner</span>
                    <h2>Where would you like to fly?</h2>
                    <p class="subtitle">Enter your route and travel date to view suitable helicopter types and an indicative estimate based on air distance.</p>

                    <div class="quote-fields">
                        <div class="quote-field">
                            <label for="origin">Flying From (City / Helipad / Airport)</label>
                            <input id="origin" name="stops[0][name]" data-helipad-search data-target-id="origin_location_id" autocomplete="off" placeholder="Search helipad, airport or city (e.g. Rohini, Mumbai, Kedarnath)" maxlength="150" required value="{{ request('origin') }}">
                            <input type="hidden" id="origin_location_id" name="stops[0][location_id]" value="{{ request('origin_location_id') }}">
                        </div>

                        <div class="quote-field">
                            <label for="destination">Flying To (Destination)</label>
                            <input id="destination" name="stops[1][name]" data-helipad-search data-target-id="destination_location_id" autocomplete="off" placeholder="Search destination helipad or city (e.g. Jaipur, Badrinath, Goa)" maxlength="150" required value="{{ request('destination') }}">
                            <input type="hidden" id="destination_location_id" name="stops[1][location_id]" value="{{ request('destination_location_id') }}">
                        </div>

                        <div class="quote-row-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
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

                    <p style="font-size: 11.5px; color: var(--muted); line-height: 1.5; margin: 12px 0 0;">
                        Indicative estimate only. Final quotation is subject to operator confirmation, aircraft availability, route, positioning and applicable charges.
                    </p>

                    <div class="quote-card-footer">
                        <span>Air-distance estimates · Verified operators</span>
                        <a href="{{ route('flights.create') }}" style="color: var(--blue); font-weight: 600;">
                            Full Calculator ↗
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
                        <strong>Safe &amp; Secure Booking</strong>
                        <span>Payment is confirmed only after operator clearance. Full refund on cancellation due to weather or technical reasons.</span>
                    </div>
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
                        Indicative charter packages for sacred pilgrimages, royal wedding flower showers, VIP corporate travel, and political tour flying. Subject to operator approval, weather and required clearances.
                    </p>
                </div>

                <div class="indicative-banner">
                    <strong>Indicative estimate only.</strong> Final quotation is subject to operator confirmation, aircraft availability, route, positioning and applicable charges. Key pricing factors include aircraft type, flying time, ferry positioning, applicable taxes (GST), landing/parking charges, crew expenses and operator availability. Separate local permission fees (DM/SDM, police, fire NOC) are excluded unless expressly stated.
                </div>

                <div class="fleet-grid">
                    @forelse($packages as $pkg)
                        <article class="fleet-card" style="padding: 0; overflow: hidden;">
                            <img src="{{ $pkg->featured_image ?? 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=1200&q=80' }}" alt="{{ $pkg->name }}" loading="lazy" style="height: 180px; width: 100%; object-fit: cover;">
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
                                <div class="fleet-rate" style="margin-top: auto; padding-top: 14px; border-top: 1px solid var(--line); display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                                    <div>
                                        <div style="font-size: 11px; color: var(--muted); text-transform: uppercase; font-weight: 600;">Indicative Estimate</div>
                                        <div style="font-size: 15px; font-weight: 800; color: var(--navy);">
                                            Get Custom Quote
                                        </div>
                                        <div style="font-size: 11px; color: var(--muted);">Subject to operator confirmation</div>
                                    </div>
                                    <a class="btn btn-primary btn-sm" href="{{ route('packages.show', $pkg->slug) }}">View Estimate &amp; Book →</a>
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
                        ['Private Charter', 'Point-to-point intercity charters tailored to your schedule. Fly direct between private helipads, airports, and private estates without traffic delays.', '🚁', '01', route('service.delhi-ncr'), 'Explore Delhi NCR & India charter'],
                        ['Corporate Mobility', 'Time-critical business transfers, multi-city board meetings, remote industrial site surveys, and factory visits across India with strict discretion and confidentiality.', '💼', '02', route('flights.create', ['service' => 'Corporate charter']), 'Request corporate quote'],
                        ['Wedding Helicopter Flights', 'Majestic bride and groom entrances, flower petal drops, VIP family shuttles, and memorable aerial photography for your wedding celebrations.', '💍', '03', route('service.wedding'), 'Explore wedding helicopter details'],
                        ['Pilgrimage & Sacred Shrines', 'Dedicated charter coordination to sacred destinations including Kedarnath, Badrinath, Char Dham Yatra, Vaishno Devi, Shirdi, and Tirupati.', '🛕', '04', route('service.chardham'), 'Explore Char Dham & Kedarnath'],
                        ['Luxury Escapes & Tourism', 'Panoramic aerial tours, private fly-ins to remote heritage palaces, tiger reserve luxury lodges, and secluded island destinations.', '🌄', '05', route('service.jaipur-rajasthan'), 'Explore Rajasthan & palace routes'],
                        ['Aerial Survey & Specialist Missions', 'Authorized aerial filming mounts, power line and pipeline inspection, GIS topographical surveys, and specialist logistics operations.', '📷', '06', route('flights.create', ['service' => 'Aerial survey']), 'Request specialist mission quote']
                    ] as [$title, $description, $icon, $number, $serviceUrl, $linkText])
                    <article class="service-card">
                        <div class="service-icon-box">{{ $icon }}</div>
                        <span class="service-number">{{ $number }}</span>
                        <h3>{{ $title }}</h3>
                        <p>{{ $description }}</p>
                        <a class="service-link" href="{{ $serviceUrl }}">
                            {{ $linkText }} <span aria-hidden="true">→</span>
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
                    <a class="corridor-item" href="{{ route('service.delhi-ncr') }}">
                        <div class="corridor-region">North India Corridor</div>
                        <div class="corridor-route">Helicopter Charter Delhi NCR / Gurugram</div>
                        <div class="corridor-time">Delhi ↔ Gurugram / Jaipur / Chandigarh / Agra · Executive &amp; Events</div>
                        <span class="corridor-link">View routes, costs &amp; permissions →</span>
                    </a>

                    <a class="corridor-item" href="{{ route('service.dehradun-kedarnath') }}">
                        <div class="corridor-region">Himalayan Corridor</div>
                        <div class="corridor-route">Dehradun ↔ Kedarnath Helicopter Charter</div>
                        <div class="corridor-time">Approx. 40 mins flight time (subject to weather &amp; slots)</div>
                        <span class="corridor-link">View Kedarnath charter details →</span>
                    </a>

                    <a class="corridor-item" href="{{ route('service.chardham') }}">
                        <div class="corridor-region">Sacred Pilgrimage</div>
                        <div class="corridor-route">Char Dham Yatra by Helicopter</div>
                        <div class="corridor-time">Yamunotri · Gangotri · Kedarnath · Badrinath multi-stop circuit</div>
                        <span class="corridor-link">View Char Dham itinerary &amp; guide →</span>
                    </a>

                    <a class="corridor-item" href="{{ route('service.mumbai-pune-shirdi') }}">
                        <div class="corridor-region">Western Business &amp; Pilgrimage Hub</div>
                        <div class="corridor-route">Mumbai ↔ Pune / Shirdi Helicopter Charter</div>
                        <div class="corridor-time">Approx. 35–55 mins flight time · Corporate &amp; Shirdi Darshan</div>
                        <span class="corridor-link">View western corridor details →</span>
                    </a>

                    <a class="corridor-item" href="{{ route('service.jaipur-rajasthan') }}">
                        <div class="corridor-region">Heritage &amp; Tourism</div>
                        <div class="corridor-route">Jaipur / Rajasthan Palace Transfers</div>
                        <div class="corridor-time">Jaipur ↔ Udaipur / Jodhpur / Jaisalmer · Events &amp; Tourism</div>
                        <span class="corridor-link">View Rajasthan charter guide →</span>
                    </a>

                    <a class="corridor-item" href="{{ route('service.wedding') }}">
                        <div class="corridor-region">Celebrations &amp; Events</div>
                        <div class="corridor-route">Wedding Helicopter &amp; Flower Shower</div>
                        <div class="corridor-time">Royal entry, bidaai &amp; petal drop · Permissions disclosed upfront</div>
                        <span class="corridor-link">View wedding booking requirements →</span>
                    </a>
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
                        Aviation charters demand strict adherence to safety protocols. JSR Aviation operates as an independent aviation charter brokerage and booking platform — all flights are operated by third-party DGCA-approved Non-Scheduled Operator Permit (NSOP) carriers. We maintain transparency on operator vetting, indicative pricing, payment milestones, and cancellation terms.
                    </p>
                    <div style="display: flex; flex-wrap: wrap; gap: 12px;">
                        <a class="btn btn-primary" href="{{ route('flights.create') }}">
                            Get a Helicopter Quote →
                        </a>
                        <a class="btn btn-outline" href="{{ route('about') }}">
                            About JSR Aviation
                        </a>
                        <a class="btn btn-outline" href="{{ route('terms') }}#cancellation-refund">
                            Cancellation &amp; Refund Policy
                        </a>
                    </div>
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

        <!-- Frequently Asked Questions Section -->
        <section class="section-block bg-light" id="faqs" style="border-top: 1px solid var(--line);" aria-labelledby="faq-heading">
            <div class="container">
                <div class="section-heading">
                    <div class="eyebrow">Before You Fly</div>
                    <h2 class="section-title" id="faq-heading">Frequently Asked Questions</h2>
                    <p class="section-subtitle">
                        Clear answers on how indicative estimates work, passenger and baggage limits, permissions, payments, weather contingencies, and cancellations.
                    </p>
                </div>

                <div class="faq-grid">
                    <details class="faq-item" open>
                        <summary>How does the instant route estimate work?</summary>
                        <p>When you enter your departure, destination, travel date, and passenger count in the Instant Route Planner, our system calculates straight-line air distance (not road kilometers) and matches helicopter types capable of flying that route. It displays an indicative flight-time estimate based on configured hourly rates and minimum flying hours.</p>
                    </details>

                    <details class="faq-item">
                        <summary>Is the online estimate the final booking price?</summary>
                        <p>No. Indicative estimate only. Final quotation is subject to operator confirmation, aircraft availability, route, positioning (ferry flying), applicable taxes (GST), landing/parking/handling charges, crew halt or waiting fees, and any separately applicable local permission expenses.</p>
                    </details>

                    <details class="faq-item">
                        <summary>Who operates the helicopter flight?</summary>
                        <p>JSR Aviation Private Limited acts strictly as an independent aviation charter brokerage and coordinator. Every flight is operated by a third-party Directorate General of Civil Aviation (DGCA) certified Non-Scheduled Operator Permit (NSOP) holder, which remains responsible for aircraft airworthiness, flight crew, operational control, and insurance.</p>
                    </details>

                    <details class="faq-item">
                        <summary>How many passengers can fly in a helicopter?</summary>
                        <p>Capacity depends on the helicopter model, route altitude, temperature, and combined passenger plus baggage weight. Single-engine light helicopters commonly seat 4 to 6 passengers, while twin-engine aircraft offer larger cabin configurations. Final payload approval is always confirmed by the operator and Pilot-in-Command.</p>
                    </details>

                    <details class="faq-item">
                        <summary>What are the luggage limits on private helicopter charters?</summary>
                        <p>Helicopter baggage compartments are compact and weight-sensitive. Soft duffle bags are strongly recommended over rigid suitcases. Always share approximate passenger weight and total baggage weight when requesting your quotation so the operator can verify payload feasibility.</p>
                    </details>

                    <details class="faq-item">
                        <summary>What is the payment process and when is my booking confirmed?</summary>
                        <p>No payment is collected when generating an online estimate or submitting an initial request. First, the operator reviews availability, permissions, and final pricing. Only after you accept the operator-approved quotation do you proceed to advance payment via authorized gateway or bank transfer. A flight is confirmed once payment is verified and the operator issues final operational confirmation.</p>
                    </details>

                    <details class="faq-item">
                        <summary>What are the cancellation and refund conditions?</summary>
                        <p>Customer-initiated cancellations follow the operator-specific cancellation slabs and terms shown before payment on your quotation. If a flight cannot depart due to weather or aircraft technical reasons, unutilized charter funds are refunded or credited as per the operating carrier’s policy after deducting any non-refundable statutory fees already incurred. Read the full <a href="{{ route('terms') }}#cancellation-refund" style="color: var(--blue); text-decoration: underline;">Cancellation &amp; Refund Policy</a> in our Terms &amp; Conditions.</p>
                    </details>

                    <details class="faq-item">
                        <summary>How do weather and visibility affect helicopter schedules?</summary>
                        <p>Most private helicopter charters operate under daylight Visual Flight Rules (VFR), especially in mountainous corridors such as Kedarnath, Badrinath, and Char Dham. Flights remain subject to prevailing weather, cloud cover, wind limits, ATC slots, NOTAMs, and Pilot-in-Command safety discretion.</p>
                    </details>

                    <details class="faq-item">
                        <summary>Are landing permissions included for weddings, farmhouses, or private sites?</summary>
                        <p>Landings outside civil airports or approved helipads require site inspection and clearances from local authorities (typically District Magistrate/SDM, local police, fire brigade, and helipad readiness). Unless expressly itemized in your approved quotation, statutory permission fees and ground preparation expenses are strictly excluded from flight charges.</p>
                    </details>

                    <details class="faq-item">
                        <summary>How far in advance should I book a helicopter?</summary>
                        <p>For standard airport-to-airport charters, requesting 3 to 7 days in advance helps secure preferred aircraft positioning. For peak Char Dham pilgrimage windows, weddings requiring District Magistrate permissions, or multi-city corporate tours, booking 2 to 4 weeks ahead is strongly recommended. Urgent requests can be discussed directly with our operations desk via call or WhatsApp.</p>
                    </details>
                </div>
            </div>
        </section>

        <!-- Closing Call-to-Action Card -->
        <section class="container" id="about" style="padding-top: 72px;">
            <div class="closing-banner">
                <div class="eyebrow" style="background: rgba(255,255,255,0.15); color: #ffffff;">Ready to plan your flight?</div>
                <h2>Tell us where. We’ll make the sky simpler.</h2>
                <p>
                    Share your route and travel requirements to view an indicative flight-time estimate, or speak directly with our Gurugram flight operations desk.
                </p>
                <div class="closing-actions">
                    <a class="btn btn-gold" href="{{ route('flights.create') }}">
                        Get Instant Quote →
                    </a>
                    <a class="btn btn-outline" href="tel:+918595941674" style="background: rgba(255,255,255,0.12); border-color: rgba(255,255,255,0.35); color: #ffffff;">
                        Call +91 8595941674
                    </a>
                    <a class="btn btn-whatsapp" href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer">
                        WhatsApp Us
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
                        <img src="{{ asset('images/logo-transparent.png') }}" alt="JSR Aviation Logo" loading="lazy" style="height: 44px; width: auto; max-width: 130px; object-fit: contain;">
                        <span>JSR AVIATION</span>
                    </a>
                    <p style="font-size: 13.5px; color: var(--muted); line-height: 1.6; max-width: 320px;">
                        India’s independent helicopter charter brokerage and booking platform connecting private travelers, corporations, and event planners with verified DGCA NSOP operators.
                    </p>
                </div>

                <div class="footer-col">
                    <h4>Popular Routes &amp; Services</h4>
                    <ul>
                        <li><a href="{{ route('service.delhi-ncr') }}">Delhi NCR / Gurugram Charter</a></li>
                        <li><a href="{{ route('service.wedding') }}">Wedding Helicopter &amp; Flower Shower</a></li>
                        <li><a href="{{ route('service.chardham') }}">Char Dham Yatra by Helicopter</a></li>
                        <li><a href="{{ route('service.dehradun-kedarnath') }}">Dehradun / Kedarnath Charter</a></li>
                        <li><a href="{{ route('service.mumbai-pune-shirdi') }}">Mumbai / Pune / Shirdi Charter</a></li>
                        <li><a href="{{ route('service.jaipur-rajasthan') }}">Jaipur / Rajasthan Charter</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Company &amp; Policies</h4>
                    <ul>
                        <li><a href="{{ route('about') }}">About Us</a></li>
                        <li><a href="{{ route('packages.index') }}">Helicopter Packages</a></li>
                        <li><a href="{{ route('flights.create') }}">Instant Online Estimate</a></li>
                        <li><a href="#safety">Safety &amp; DGCA Standards</a></li>
                        <li><a href="#faqs">FAQs</a></li>
                        <li><a href="{{ route('terms') }}">Terms &amp; Conditions</a></li>
                        <li><a href="{{ route('terms') }}#cancellation-refund">Cancellation &amp; Refund Policy</a></li>
                        <li><a href="{{ route('privacy') }}">Privacy Policy</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Flight Operations &amp; Access</h4>
                    <ul>
                        <li><a href="{{ route('login') }}">Operations Staff Sign In</a></li>
                        <li><a href="{{ route('login') }}">Operator Portal Access</a></li>
                        <li><a href="#safety">DGCA Operator Compliance</a></li>
                    </ul>
                    <div style="margin-top: 16px; font-size: 12px; color: var(--muted); line-height: 1.6;">
                        Flight Operations Desk:<br>
                        <a href="mailto:info@jsraviation.co.in" style="color: var(--ink); font-weight: 700;">info@jsraviation.co.in</a><br>
                        <a href="tel:+918595941674" style="color: var(--ink); font-weight: 600;">+91 8595941674</a> ·
                        <a href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer" style="color: #166534; font-weight: 600;">WhatsApp</a><br>
                        <span>Unit No. 309, 3rd Floor, Tower-A of Eleven Bay (former SAS Tower), Support Area, Medicity, Sector-38, Gurgaon 122001</span>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <div>
                    © {{ now()->year }} JSR Aviation Private Limited. All rights reserved.
                </div>
                <div style="font-size: 11px; color: var(--muted); max-width: 580px; text-align: right;">
                    Disclaimer: JSR Aviation operates as an aviation brokerage and charter arranger. All flights are operated by DGCA-approved independent Non-Scheduled Operators (NSOP). All flights remain subject to operator approval, weather conditions, daylight hours, air traffic clearances, and site landing permissions.
                </div>
            </div>
        </div>
    </footer>
    @include('partials.mobile-cta-bar')
    @include('partials.helipad-autocomplete')
</body>
</html>
