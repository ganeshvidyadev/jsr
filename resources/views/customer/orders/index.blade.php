<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Bookings & Orders | JSR Aviation</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <style>
        :root {
            --brand: #1e40af;
            --brand-dark: #1e3a8a;
            --bg-canvas: #f8fafc;
            --bg-card: #ffffff;
            --border: #e2e8f0;
            --text-main: #0f172a;
            --text-muted: #64748b;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Inter, system-ui, -apple-system, sans-serif;
            background: var(--bg-canvas);
            color: var(--text-main);
            -webkit-font-smoothing: antialiased;
        }
        header {
            background: #ffffff;
            border-bottom: 1px solid var(--border);
            padding: 16px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 18px;
            font-weight: 800;
            color: var(--text-main);
            text-decoration: none;
        }
        .container {
            max-width: 1160px;
            margin: 32px auto 64px;
            padding: 0 20px;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 16px;
        }
        h1 {
            font-size: 28px;
            font-weight: 800;
            margin: 0;
            letter-spacing: -0.02em;
        }
        .user-tag {
            font-size: 13px;
            color: var(--text-muted);
            background: #f1f5f9;
            padding: 6px 14px;
            border-radius: 9999px;
            font-weight: 500;
        }
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.04);
        }
        .section-title {
            font-size: 18px;
            font-weight: 700;
            margin: 0 0 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .order-item {
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            transition: all 0.15s ease;
        }
        .order-item:hover {
            border-color: #cbd5e1;
            box-shadow: 0 6px 12px -2px rgba(15, 23, 42, 0.05);
        }
        .badge {
            display: inline-block;
            font-size: 11.5px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 9999px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-confirmed { background: #dcfce7; color: #166534; }
        .badge-active { background: #eff6ff; color: #1e40af; }
        .badge-neutral { background: #f1f5f9; color: #475569; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: background 0.15s;
        }
        .btn-primary { background: var(--brand); color: #ffffff; }
        .btn-primary:hover { background: var(--brand-dark); }
        .btn-secondary { background: #f1f5f9; color: #1e293b; border: 1px solid var(--border); }
        .btn-secondary:hover { background: #e2e8f0; }
        .btn-success { background: #15803d; color: #ffffff; }
        .btn-success:hover { background: #166534; }
        .empty-box {
            text-align: center;
            padding: 32px 16px;
            color: var(--text-muted);
            font-size: 14px;
        }
        .actions-group {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <header>
        <a class="brand" href="{{ url('/') }}">
            <img src="{{ asset('images/logo-transparent.png') }}" alt="JSR Aviation Logo" style="height: 38px; width: auto; max-width: 100px; object-fit: contain;">
            <span>JSR AVIATION</span>
        </a>
        <div style="display: flex; align-items: center; gap: 16px;">
            <a href="{{ route('flights.create') }}" class="btn btn-primary" style="padding: 8px 16px;">+ Request Flight</a>
            <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                @csrf
                <button type="submit" class="btn btn-secondary" style="padding: 8px 14px;">Sign Out</button>
            </form>
        </div>
    </header>

    <main class="container">
        <div class="page-header">
            <div>
                <h1>My Charter Orders & Bookings</h1>
                <p style="color: var(--text-muted); margin: 6px 0 0; font-size: 14.5px;">Track your journey approvals, confirmed flight schedules, and download invoices.</p>
            </div>
            <div class="user-tag">
                Logged in as: <strong>{{ $user->email }}</strong>
            </div>
        </div>

        @if(session('status'))
            <div style="background: #eff6ff; border-left: 4px solid #3b82f6; padding: 14px 18px; color: #1e40af; border-radius: 0 8px 8px 0; margin-bottom: 24px; font-size: 14px;">
                {{ session('status') }}
            </div>
        @endif

        <!-- Flight Quotations & Point-to-Point Bookings -->
        <section class="card">
            <h2 class="section-title">
                <span>🚁</span> Point-to-Point Helicopter Flights ({{ $flightQuotations->count() }})
            </h2>

            @forelse($flightQuotations as $quotation)
                <div class="order-item">
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                            <strong style="font-size: 16px; color: var(--brand);">{{ $quotation->reference }}</strong>
                            @php
                                $statusVal = $quotation->status->value ?? (string)$quotation->status;
                                $isPaid = $quotation->payment?->paid_at !== null;
                                $badgeClass = match($statusVal) {
                                    'BOOKING_CONFIRMED' => 'badge-confirmed',
                                    'PAYMENT_PENDING' => 'badge-pending',
                                    'OPERATIONAL_CONFIRMATION_PENDING' => 'badge-active',
                                    default => 'badge-neutral',
                                };
                            @endphp
                            <span class="badge {{ $badgeClass }}">{{ str_replace('_', ' ', $statusVal) }}</span>
                            @if($isPaid)
                                <span class="badge badge-confirmed">PAID</span>
                            @endif
                        </div>
                        <div style="font-size: 15px; font-weight: 600; margin-bottom: 4px;">
                            {{ $quotation->pickup['formatted_address'] ?? 'Departure' }} → {{ $quotation->dropoff['formatted_address'] ?? 'Destination' }}
                        </div>
                        <div style="font-size: 13px; color: var(--text-muted);">
                            Travel: <strong>{{ $quotation->departure_at ? $quotation->departure_at->format('d M Y, H:i') : 'Date not set' }}</strong> · 
                            {{ $quotation->passengers }} passengers · {{ $quotation->service->name ?? 'Charter' }}
                        </div>
                    </div>

                    <div class="actions-group">
                        <a href="{{ $quotation->customerUrl() }}" class="btn btn-secondary">
                            View Order Details →
                        </a>

                        @if($isPaid && $quotation->booking)
                            <a href="{{ route('customer.orders.flight-invoice', $quotation) }}" class="btn btn-success" title="Download Official Tax Invoice PDF">
                                📥 Download Invoice (PDF)
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="empty-box">
                    No point-to-point flight requests submitted yet.<br>
                    <a href="{{ route('flights.create') }}" style="color: var(--brand); font-weight: 600; display: inline-block; margin-top: 8px;">Plan a flight with instant quote →</a>
                </div>
            @endforelse
        </section>

        <!-- Helicopter Packages (Char Dham, Wedding Entry, etc.) -->
        <section class="card">
            <h2 class="section-title">
                <span>📦</span> Helicopter Packages & Event Flights ({{ $packageBookings->count() }})
            </h2>

            @forelse($packageBookings as $pkgBooking)
                <div class="order-item">
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                            <strong style="font-size: 16px; color: var(--brand);">{{ $pkgBooking->booking_number }}</strong>
                            <span class="badge {{ $pkgBooking->isPaid() ? 'badge-confirmed' : 'badge-pending' }}">
                                {{ strtoupper(str_replace('_', ' ', $pkgBooking->status)) }}
                            </span>
                            @if($pkgBooking->isPaid())
                                <span class="badge badge-confirmed">PAID</span>
                            @endif
                        </div>
                        <div style="font-size: 15px; font-weight: 600; margin-bottom: 4px;">
                            {{ $pkgBooking->package->name ?? 'Helicopter Package' }}
                        </div>
                        <div style="font-size: 13px; color: var(--text-muted);">
                            Date: <strong>{{ $pkgBooking->departure_date->format('d M Y') }}</strong> · 
                            Helipad: {{ $pkgBooking->origin_helipad }} @if($pkgBooking->destination_venue) (Venue: {{ $pkgBooking->destination_venue }}) @endif · 
                            Total: <strong>₹{{ number_format($pkgBooking->total_amount, 2) }}</strong>
                        </div>
                    </div>

                    <div class="actions-group">
                        @if($pkgBooking->isPaid())
                            <a href="{{ route('customer.orders.package-invoice', $pkgBooking) }}" class="btn btn-success">
                                📥 Download Invoice (PDF)
                            </a>
                        @else
                            <span style="font-size: 12.5px; color: var(--text-muted); font-style: italic;">
                                Awaiting operator review & payment activation
                            </span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="empty-box">
                    No package bookings placed yet.<br>
                    <a href="{{ route('packages.index') }}" style="color: var(--brand); font-weight: 600; display: inline-block; margin-top: 8px;">Explore Char Dham & Wedding Packages →</a>
                </div>
            @endforelse
        </section>

        <!-- Bespoke Charter Inquiries -->
        @if($charterRequests->isNotEmpty())
        <section class="card">
            <h2 class="section-title">
                <span>📋</span> Bespoke Charter Inquiries ({{ $charterRequests->count() }})
            </h2>

            @foreach($charterRequests as $charter)
                <div class="order-item">
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                            <strong style="font-size: 16px; color: var(--brand);">{{ $charter->request_number }}</strong>
                            <span class="badge badge-neutral">{{ strtoupper($charter->status->value ?? $charter->status) }}</span>
                        </div>
                        <div style="font-size: 14px; font-weight: 500;">
                            @if($charter->segments->isNotEmpty())
                                {{ $charter->segments->first()->origin_text }} → {{ $charter->segments->first()->destination_text }}
                                (Date: {{ $charter->segments->first()->departure_date->format('d M Y') }})
                            @else
                                Bespoke Inquiry
                            @endif
                        </div>
                    </div>
                    <div>
                        @if($charter->customerQuotes->isNotEmpty())
                            <a href="{{ $charter->customerQuotes->first()->customerUrl() }}" class="btn btn-primary">
                                View Quotation Options →
                            </a>
                        @else
                            <span style="font-size: 13px; color: var(--text-muted);">
                                Operations team is reviewing options
                            </span>
                        @endif
                    </div>
                </div>
            @endforeach
        </section>
        @endif
    </main>
</body>
</html>
