<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Quotation Accepted · JSR Aviation</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <style>
        :root {
            --font: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --bg-canvas: #f8fafc;
            --bg-card: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --brand-primary: #1e40af;
            --border-light: #e2e8f0;
        }
        *{box-sizing:border-box}
        body{
            margin:0;
            min-height:100vh;
            display:grid;
            place-items:center;
            background:var(--bg-canvas);
            color:var(--text-main);
            font-family:var(--font);
            padding:24px;
            -webkit-font-smoothing:antialiased;
        }
        .confirmation-card{
            background:var(--bg-card);
            border:1px solid var(--border-light);
            border-radius:18px;
            box-shadow:0 10px 30px -5px rgba(15, 23, 42, 0.08);
            max-width:580px;
            width:100%;
            padding:48px 36px;
            text-align:center;
        }
        .icon-circle{
            width:64px;
            height:64px;
            border-radius:50%;
            background:#f0fdf4;
            color:#16a34a;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            font-size:28px;
            margin-bottom:24px;
            border:2px solid #bbf7d0;
        }
        h1{
            font-size:clamp(22px, 3.5vw, 28px);
            font-weight:800;
            letter-spacing:-.025em;
            margin:0 0 12px;
            color:var(--text-main);
        }
        .ref-box{
            background:#f1f5f9;
            border:1px solid var(--border-light);
            border-radius:8px;
            padding:12px 18px;
            display:inline-block;
            margin:16px 0 20px;
            font-size:15px;
            color:#1e293b;
        }
        .lead{
            color:var(--text-muted);
            font-size:14.5px;
            line-height:1.7;
            margin:0 0 32px;
        }
        .alert-box{
            background:#fffbeb;
            border-left:4px solid #f59e0b;
            color:#92400e;
            padding:14px 18px;
            border-radius:0 8px 8px 0;
            text-align:left;
            font-size:13px;
            line-height:1.6;
            margin-bottom:28px;
        }
        .btn{
            display:inline-block;
            background:var(--brand-primary);
            color:#ffffff;
            font-weight:600;
            font-size:14px;
            padding:12px 28px;
            border-radius:8px;
            text-decoration:none;
            transition:background .15s;
        }
        .btn:hover{background:#1d4ed8;text-decoration:none}
        .footer-note{
            margin-top:28px;
            font-size:12px;
            color:var(--text-muted);
        }
    </style>
</head>
<body>
<main class="confirmation-card">
    <div style="margin-bottom: 20px;">
        <img src="{{ asset('images/logo-transparent.png') }}" alt="JSR Aviation Logo" style="height: 48px; width: auto; max-width: 140px; object-fit: contain;">
    </div>
    <div class="icon-circle">✓</div>
    <h1>Quotation accepted</h1>
    
    @if(session('booking_number'))
    <div class="ref-box">
        Your provisional booking reference is <strong>{{ session('booking_number') }}</strong>.
    </div>
    @endif

    <div class="alert-box">
        Payment and operator confirmation are still required before the flight is confirmed.
    </div>

    <p class="lead">
        Our operations dispatch team has notified the operating carrier. You will receive invoice details and payment instructions via email.
    </p>

    <div>
        <a class="btn" href="{{ url('/') }}">Return to Homepage</a>
    </div>

    <p class="footer-note">
        JSR Aviation Private Charter Network
    </p>
</main>
</body>
</html>
