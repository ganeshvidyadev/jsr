<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'AeroBroker India' }}</title>
    <style>
        :root{font-family:Inter,system-ui,sans-serif;color-scheme:dark}*{box-sizing:border-box}
        body{margin:0;background:#07111f;color:#edf4ff}a{color:#d9b66f}
        .shell{min-height:100vh;display:grid;grid-template-columns:250px minmax(0,1fr)}
        .sidebar{padding:28px 22px;background:#0b1728;border-right:1px solid #1c2e45}
        .brand{color:#d9b66f;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
        .nav{margin-top:36px;display:grid;gap:10px}
        .nav a{display:block;padding:12px 14px;border-radius:10px;color:inherit;text-decoration:none;background:#14243a}
        .content{padding:36px;min-width:0}.topbar{display:flex;gap:16px;flex-wrap:wrap;justify-content:space-between;align-items:center;margin-bottom:32px}
        .button{display:inline-block;border:0;border-radius:9px;padding:10px 15px;background:#d9b66f;color:#111827;font-weight:700;text-decoration:none;cursor:pointer}
        .card{padding:24px;border:1px solid #213751;border-radius:16px;background:#0d1b2e}.card+.card{margin-top:20px}.muted{color:#9fb0c6}
        .form-grid,.detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;margin-bottom:24px}.full-width{grid-column:1/-1}
        label{display:block;margin-bottom:8px}input,select,textarea{font:inherit;padding:10px;border:1px solid #405570;border-radius:6px;background:#07111f;color:#edf4ff}
        .form-grid input,.form-grid select,.form-grid textarea{width:100%}textarea{min-height:100px;resize:vertical}
        .filters{display:flex;align-items:end;flex-wrap:wrap;gap:16px}.filters input,.filters select{max-width:100%}
        .table-scroll{overflow-x:auto}table{width:100%;border-collapse:collapse;margin-top:20px}th,td{text-align:left;padding:12px;border-bottom:1px solid #213751}
        dd{margin:6px 0 0;overflow-wrap:anywhere}.preserve-lines{white-space:pre-wrap;overflow-wrap:anywhere}
        :focus-visible{outline:2px solid #d9b66f;outline-offset:3px}
        @media(max-width:720px){.shell{grid-template-columns:1fr}.sidebar{padding:18px}.nav{margin-top:16px;grid-template-columns:repeat(2,minmax(0,1fr))}.content{padding:20px}.form-grid,.detail-grid{grid-template-columns:1fr}.card{padding:18px}.filters>div{width:100%}.filters input,.filters select{width:100%}}
    </style>
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="brand">AeroBroker India</div>
        <nav class="nav" aria-label="Main navigation">
            <a href="{{ route('flights.create') }}">Get helicopter quotation</a>
            @auth<a href="{{ route('flights.index') }}">My flight requests</a>@endauth
            @role('operator')<a href="{{ route('operator.flights.index') }}">Assigned flight requests</a>@endrole
            @can('charter-requests.manage')<a href="{{ route('admin.flights.index') }}">Flight quotations & bookings</a>@endcan
            @can('pricing.override')<a href="{{ route('admin.flights.setup') }}">Quotation settings</a>@endcan
            @can('dashboard.view')<a href="{{ route('dashboard') }}">Dashboard</a>@endcan
            @can('customers.manage')<a href="{{ route('admin.customers.index') }}">Customers</a>@endcan
            @can('charter-requests.manage')<a href="{{ route('admin.charter-requests.index') }}">Charter requests</a>@endcan
            @can('operators.manage')<a href="{{ route('admin.operators.index') }}">Operators</a>@endcan
            @can('aircraft.manage')<a href="{{ route('admin.aircraft.index') }}">Aircraft</a>@endcan
            @can('locations.manage')<a href="{{ route('admin.locations.index') }}">Airports & helipads</a>@endcan
        </nav>
    </aside>
    <main class="content">{{ $slot }}</main>
</div>
</body>
</html>
