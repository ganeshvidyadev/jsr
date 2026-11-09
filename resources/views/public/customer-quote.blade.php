<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $quote->quote_number }} · Helicopter Charter Options · JSR Aviation</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <style>
        :root {
            --font: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --bg-canvas: #f8fafc;
            --bg-card: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --text-secondary: #334155;
            --brand-primary: #1e40af;
            --brand-hover: #1d4ed8;
            --border-light: #e2e8f0;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.05);
            --shadow-md: 0 4px 14px -2px rgba(15, 23, 42, 0.06);
        }
        *{box-sizing:border-box}
        body{
            margin:0;
            padding:40px 20px 80px;
            background:var(--bg-canvas);
            color:var(--text-main);
            font-family:var(--font);
            -webkit-font-smoothing:antialiased;
        }
        .wrap{max-width:850px;margin:auto}
        .header-bar{
            display:flex;
            justify-content:space-between;
            align-items:center;
            border-bottom:1px solid var(--border-light);
            padding-bottom:20px;
            margin-bottom:30px;
        }
        .brand{
            color:var(--brand-primary);
            font-weight:800;
            letter-spacing:.06em;
            font-size:18px;
            text-decoration:none;
        }
        .quote-ref{
            font-size:13px;
            color:var(--text-muted);
            background:#ffffff;
            padding:6px 14px;
            border-radius:9999px;
            border:1px solid var(--border-light);
            font-weight:600;
        }
        h1{
            font-size:clamp(26px, 3.5vw, 36px);
            letter-spacing:-.03em;
            margin:0 0 8px;
            font-weight:800;
            color:var(--text-main);
        }
        .subtitle{
            color:var(--text-muted);
            font-size:15px;
            margin:0 0 32px;
            line-height:1.6;
        }
        .card{
            padding:28px;
            margin:20px 0;
            border:1px solid var(--border-light);
            border-radius:14px;
            background:var(--bg-card);
            box-shadow:var(--shadow-md);
            transition:border-color .2s, box-shadow .2s;
        }
        .card:hover{
            border-color:#cbd5e1;
            box-shadow:0 10px 25px -5px rgba(15, 23, 42, 0.08);
        }
        .card-header{
            display:flex;
            justify-content:space-between;
            align-items:flex-start;
            gap:16px;
            margin-bottom:14px;
        }
        .card h2{
            font-size:20px;
            font-weight:700;
            margin:0 0 6px;
            color:var(--text-main);
        }
        .aircraft-info{
            color:var(--text-secondary);
            font-size:14.5px;
            margin:0 0 18px;
        }
        .price{
            font-size:2rem;
            font-weight:800;
            color:var(--brand-primary);
            margin:14px 0 20px;
            letter-spacing:-.02em;
        }
        button{
            padding:12px 24px;
            border:0;
            border-radius:8px;
            background:var(--brand-primary);
            color:#ffffff;
            font-weight:700;
            font-size:14px;
            cursor:pointer;
            transition:background .15s, transform .1s;
        }
        button:hover{
            background:var(--brand-hover);
        }
        .terms-card{
            background:#ffffff;
            border:1px solid var(--border-light);
            border-radius:12px;
            padding:24px;
            margin-top:24px;
        }
        .terms-card h3{
            font-size:16px;
            font-weight:700;
            margin:0 0 10px;
            color:var(--text-main);
        }
        .terms-card p{
            font-size:14px;
            color:var(--text-secondary);
            line-height:1.7;
            margin:0;
            white-space:pre-wrap;
        }
        .notice-banner{
            background:#eff6ff;
            border-left:4px solid #3b82f6;
            color:#1e40af;
            padding:16px 20px;
            border-radius:0 8px 8px 0;
            font-size:13.5px;
            line-height:1.6;
            margin:24px 0;
        }
        footer{
            border-top:1px solid var(--border-light);
            margin-top:48px;
            padding-top:24px;
            text-align:center;
            font-size:12.5px;
            color:var(--text-muted);
        }
    </style>
</head>
<body>
<main class="wrap">
    <div class="header-bar">
        <a class="brand" href="{{ url('/') }}" style="display: flex; align-items: center; gap: 10px;">
            <img src="{{ asset('images/logo-transparent.png') }}" alt="JSR Aviation Logo" style="height: 38px; width: auto; max-width: 100px; object-fit: contain;">
            <span>JSR AVIATION</span>
        </a>
        <div class="quote-ref">{{ $quote->quote_number }}</div>
    </div>

    <h1>Your helicopter charter options</h1>
    <p class="subtitle">Quotation {{ $quote->quote_number }} · Valid until {{ $quote->valid_until->format('d M Y H:i') }} ({{ config('app.timezone') }})</p>

    <div class="notice-banner">
        Please review your tailored flight options below. Sourced through certified DGCA non-scheduled operators. Acceptance holds your provisional itinerary subject to operator slot clearance.
    </div>

    @foreach($quote->options as $option)
        <section class="card">
            <div class="card-header">
                <div>
                    <h2>{{ $option->title }}</h2>
                    <p class="aircraft-info">Aircraft: {{ $option->operatorQuote->aircraft->type->name }} · Capacity {{ $option->operatorQuote->aircraft->passenger_capacity }} passengers</p>
                </div>
            </div>
            
            <p class="price">₹{{ number_format($option->total_amount / 100, 2) }}</p>

            <form method="POST" action="{{ URL::temporarySignedRoute('customer-quotes.accept', $quote->valid_until, ['customerQuote' => $quote]) }}">
                @csrf
                <input type="hidden" name="option_id" value="{{ $option->id }}">
                <button type="submit">Accept this option →</button>
            </form>
        </section>
    @endforeach

    @if($quote->inclusions)
        <section class="terms-card">
            <h3>Inclusions</h3>
            <p>{{ $quote->inclusions }}</p>
        </section>
    @endif

    @if($quote->exclusions)
        <section class="terms-card">
            <h3>Exclusions</h3>
            <p>{{ $quote->exclusions }}</p>
        </section>
    @endif

    <footer>
        © {{ now()->year }} JSR Aviation. All flight quotations are confidential and governed by standard aviation safety standards.
    </footer>
</main>
</body>
</html>
