<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="referrer" content="no-referrer">
<title>@yield('title', 'Helicopter quotation') · JSR Aviation</title>
<link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
@include('partials.seo-head', [
    'title' => trim(View::yieldContent('title', 'Helicopter quotation')) . ' · JSR Aviation',
    'description' => trim(View::yieldContent('meta_description', 'Plan your helicopter charter journey across India with instant air-distance flight time estimates and DGCA-approved NSOP operator coordination.')),
    'keywords' => trim(View::yieldContent('meta_keywords', 'helicopter quotation India, helicopter charter estimate, private helicopter booking, JSR Aviation')),
    'canonical' => trim(View::yieldContent('canonical', url()->current())),
    'robots' => trim(View::yieldContent('robots', 'noindex, nofollow')),
    'schema' => View::hasSection('schema') ? json_decode(html_entity_decode(trim(View::yieldContent('schema')), ENT_QUOTES), true) : null,
])
<style>
:root{
    --font: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    --bg-canvas: #f8fafc;
    --bg-card: #ffffff;
    --text-main: #0f172a;
    --text-muted: #64748b;
    --text-sub: #334155;
    --brand-primary: #1e40af;
    --brand-hover: #1d4ed8;
    --brand-accent: #0284c7;
    --border-subtle: #e2e8f0;
    --border-input: #cbd5e1;
    --shadow-card: 0 4px 16px -2px rgba(15, 23, 42, 0.05), 0 2px 6px -1px rgba(15, 23, 42, 0.03);
    color-scheme: light;
}
*{box-sizing:border-box}
body{margin:0;font-family:var(--font);color:var(--text-main);background:var(--bg-canvas);-webkit-font-smoothing:antialiased}
a{color:var(--brand-primary);text-decoration:none}
a:hover{text-decoration:underline}
header{
    border-bottom:1px solid var(--border-subtle);
    padding:18px 5%;
    display:flex;
    flex-wrap:wrap;
    justify-content:space-between;
    gap:14px 20px;
    align-items:center;
    background:#ffffff;
    box-shadow:0 1px 3px rgba(0,0,0,0.02);
}
.brand{
    font-weight:800;
    letter-spacing:.08em;
    text-decoration:none;
    color:#0f172a;
    font-size:18px;
    display:inline-flex;
    align-items:center;
    gap:8px;
}
.brand:hover{text-decoration:none}
.brand-badge{
    font-size:11px;
    background:#e0e7ff;
    color:#1e40af;
    font-weight:700;
    padding:2px 7px;
    border-radius:4px;
    letter-spacing:normal;
}
header nav{display:flex;flex-wrap:wrap;gap:12px 18px;align-items:center;font-size:13.5px;font-weight:500;color:var(--text-muted)}
header nav a{color:var(--text-sub)}
header nav a:hover{color:var(--brand-primary)}
.wrap{max-width:1120px;margin:auto;padding:36px 24px 64px}
h1{font-size:clamp(26px,4vw,38px);letter-spacing:-.03em;color:#0f172a;margin:12px 0 16px;font-weight:800;line-height:1.2}
h2{font-size:20px;letter-spacing:-.02em;color:#0f172a;margin:0 0 14px;font-weight:700}
.muted{color:var(--text-muted)}
.eyebrow{font-size:12px;font-weight:700;letter-spacing:.12em;color:#2563eb;text-transform:uppercase;margin:0 0 6px}
.card{
    border:1px solid var(--border-subtle);
    background:var(--bg-card);
    border-radius:14px;
    padding:28px;
    margin:20px 0;
    box-shadow:var(--shadow-card);
}
.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px}
.wide{grid-column:1/-1}
label{display:block;font-size:13px;font-weight:600;color:var(--text-sub);margin:0 0 6px}
input,select,textarea{
    font:inherit;
    color:var(--text-main);
    background:#ffffff;
    border:1px solid var(--border-input);
    border-radius:8px;
    padding:11px 14px;
    width:100%;
    transition:border-color .15s, box-shadow .15s;
}
input:focus,select:focus,textarea:focus{
    outline:none;
    border-color:var(--brand-primary);
    box-shadow:0 0 0 3px rgba(37, 99, 235, 0.15);
}
input[type=checkbox],input[type=radio]{width:auto;margin-right:6px}
textarea{min-height:90px;resize:vertical}
button,.button{
    display:inline-block;
    font:inherit;
    font-weight:600;
    border:0;
    border-radius:8px;
    background:var(--brand-primary);
    color:#ffffff;
    padding:12px 22px;
    text-decoration:none;
    cursor:pointer;
    transition:background-color .15s, transform .1s;
}
button:hover,.button:hover{background:var(--brand-hover);text-decoration:none}
.secondary{background:#f1f5f9;color:#334155;border:1px solid var(--border-subtle)}
.secondary:hover{background:#e2e8f0;color:#0f172a}
.actions{display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-top:24px}
.notice{
    padding:16px 20px;
    border-left:4px solid #3b82f6;
    background:#eff6ff;
    color:#1e40af;
    border-radius:0 8px 8px 0;
    line-height:1.6;
    font-size:14px;
    margin:16px 0;
}
.success{
    border-left:4px solid #10b981;
    background:#f0fdf4;
    color:#065f46;
    padding:16px 20px;
    border-radius:0 8px 8px 0;
    font-size:14px;
    margin:16px 0;
}
.errors{
    background:#fef2f2;
    border-left:4px solid #ef4444;
    padding:16px 20px;
    color:#991b1b;
    border-radius:0 8px 8px 0;
    font-size:14px;
    margin:16px 0;
}
.errors ul{margin:8px 0 0;padding-left:20px}
table{width:100%;border-collapse:collapse}
th,td{padding:14px 10px;border-bottom:1px solid var(--border-subtle);text-align:left;vertical-align:top;font-size:14px}
th{color:var(--text-muted);font-weight:600;font-size:12.5px;text-transform:uppercase;letter-spacing:.03em;background:#f8fafc}
td.money,th.money{text-align:right;white-space:nowrap}
.scroll{overflow:auto;margin:16px 0;border:1px solid var(--border-subtle);border-radius:10px}
.total{font-size:24px;font-weight:800;color:var(--brand-primary)}
.badge{
    display:inline-block;
    padding:4px 10px;
    background:#e0e7ff;
    color:#1e40af;
    border-radius:999px;
    font-size:12px;
    font-weight:600;
    letter-spacing:.02em;
}
.steps{display:flex;gap:16px;flex-wrap:wrap;color:var(--text-muted);font-size:13px;margin-bottom:20px}
.steps span{padding:6px 12px;background:#f1f5f9;border-radius:6px}
.steps .current{background:#e0e7ff;color:#1e40af;font-weight:700}
.route{font-size:22px;font-weight:700;color:#0f172a;margin:6px 0}
.small{font-size:13px}
.preserve{white-space:pre-wrap;background:#f8fafc;padding:12px 16px;border-radius:8px;border:1px solid var(--border-subtle)}
details{margin:16px 0;border:1px solid var(--border-subtle);border-radius:8px;padding:12px 16px;background:#f8fafc}
summary{cursor:pointer;font-weight:600;color:var(--brand-primary)}
.aircraft-preview{display:flex;gap:20px;align-items:center;margin-top:20px;padding:16px;background:#f8fafc;border:1px solid var(--border-subtle);border-radius:10px}
.aircraft-preview img{width:180px;height:120px;object-fit:cover;border-radius:8px}
footer{border-top:1px solid var(--border-subtle);padding-top:24px;margin-top:48px;font-size:13px;color:var(--text-muted);line-height:1.6}
button:disabled{opacity:.5;cursor:not-allowed}
:focus-visible{outline:2px solid var(--brand-primary);outline-offset:2px}
[hidden]{display:none!important}
@media(max-width:680px){
    .grid{grid-template-columns:1fr}
    .wrap{padding:24px 16px}
    .card{padding:20px}
    .aircraft-preview{display:block}
    .aircraft-preview img{width:100%;height:180px;margin-bottom:12px}
    header{font-size:13px;padding:14px 4%;justify-content:center;text-align:center}
    header nav{justify-content:center}
    .money{font-size:13px}
}
</style>
</head>
<body>
<header>
    <a class="brand" href="{{ url('/') }}" style="display: flex; align-items: center; gap: 10px;">
        <img src="{{ asset('images/logo-transparent.png') }}" alt="JSR Aviation Logo" style="height: 38px; width: auto; max-width: 110px; object-fit: contain;">
        <span>JSR AVIATION</span>
    </a>
    <nav>
        <a href="{{ route('flights.create') }}">+ New quotation</a>
        <a href="{{ route('packages.index') }}">Packages</a>
        <a href="{{ route('about') }}">About Us</a>
        <a href="{{ url('/') }}#services">Services</a>
        <a href="tel:+918595941674">Call Now</a>
        <a href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer" style="color:#166534;font-weight:600">WhatsApp</a>
        @auth
            @if(auth()->user()->isCustomer())
                <a href="{{ route('customer.orders.index') }}">My bookings</a>
            @else
                <a href="{{ route('dashboard') }}">Dashboard</a>
            @endif
        @else
            <a href="{{ route('login') }}">Operator sign in</a>
        @endauth
    </nav>
</header>
<main class="wrap">
@if(session('status'))<p class="success" role="status">{{ session('status') }}</p>@endif
@if($errors->any())<div class="errors" role="alert"><strong>Please check the request</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')
<footer>All flights are operated by independent DGCA-approved NSOP carriers and remain subject to operator approval, weather, aviation rules, landing permissions, operational feasibility and helicopter availability. All times use Indian Standard Time (IST). · <a href="{{ route('about') }}">About Us</a> · <a href="{{ route('terms') }}">Terms &amp; Conditions</a> · <a href="{{ route('terms') }}#cancellation-refund">Cancellation &amp; Refunds</a> · <a href="{{ route('privacy') }}">Privacy Policy</a></footer>
</main>
@include('partials.mobile-cta-bar')
@yield('scripts')
</body></html>
