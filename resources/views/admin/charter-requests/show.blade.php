<x-layouts.app title="{{ $charterRequest->request_number }} | Charter Request Details">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted"><a href="{{ route('admin.charter-requests.index') }}" style="color: var(--text-muted);">← Charter Requests</a> / {{ $charterRequest->request_number }}</div>
            <h1>{{ $charterRequest->request_number }}</h1>
        </div>
        <div class="topbar-actions">
            @php
                $statusVal = $charterRequest->status->value ?? $charterRequest->status;
                $statusBadge = match($statusVal) {
                    'confirmed', 'completed', 'accepted' => 'badge-success',
                    'reviewing', 'operator-search', 'quote-received' => 'badge-info',
                    'customer-quote-sent', 'payment-pending', 'negotiation' => 'badge-warning',
                    'cancelled', 'lost' => 'badge-danger',
                    default => 'badge-neutral',
                };
            @endphp
            <span class="badge {{ $statusBadge }}" style="font-size: 13px; padding: 6px 14px;">
                {{ str($statusVal)->replace('-', ' ')->title() }}
            </span>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)<p style="margin: 0;">{{ $error }}</p>@endforeach
        </div>
    @endif

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; align-items: start;">
        <!-- Left Column: Details -->
        <div>
            <!-- Customer & Requirements Card -->
            <section class="card">
                <h2>Client Information & Itinerary</h2>
                <div class="detail-grid">
                    <div>
                        <span class="muted" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Customer</span>
                        <div style="font-size: 16px; font-weight: 700; margin-top: 4px;">
                            {{ $charterRequest->customer->first_name }} {{ $charterRequest->customer->last_name }}
                        </div>
                        <div class="muted" style="font-size: 13px; margin-top: 2px;">
                            ✉️ {{ $charterRequest->customer->email }}<br>
                            📞 {{ $charterRequest->customer->phone }}
                            @if($charterRequest->customer->whatsapp) · WhatsApp: {{ $charterRequest->customer->whatsapp }} @endif
                        </div>
                        @if($charterRequest->customer->company)
                            <div style="font-size: 12px; margin-top: 4px; color: var(--brand-primary); font-weight: 500;">
                                🏢 {{ $charterRequest->customer->company }}
                            </div>
                        @endif
                    </div>

                    <div>
                        <span class="muted" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Mission & Trip</span>
                        <div style="font-size: 14px; font-weight: 600; margin-top: 4px;">
                            Purpose: {{ str($charterRequest->purpose->value ?? $charterRequest->purpose)->replace('-', ' ')->title() }}
                        </div>
                        <div class="muted" style="font-size: 13px; margin-top: 2px;">
                            Trip Type: {{ str($charterRequest->trip_type->value ?? $charterRequest->trip_type)->replace('-', ' ')->title() }}<br>
                            Passengers: <strong>{{ $charterRequest->total_passengers }}</strong>
                            ({{ $charterRequest->adults }} adults, {{ $charterRequest->children }} children, {{ $charterRequest->infants }} infants)
                        </div>
                        @if($charterRequest->budget_amount)
                            <div style="font-size: 13px; font-weight: 600; color: var(--brand-accent); margin-top: 4px;">
                                Budget: INR {{ number_format($charterRequest->budget_amount) }}
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Segments / Legs -->
                <h3 style="font-size: 14px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin: 20px 0 10px;">
                    Flight Segments
                </h3>
                <div style="display: grid; gap: 10px;">
                    @foreach($charterRequest->segments as $index => $segment)
                    <div style="padding: 12px 16px; border: 1px solid var(--border-light); border-radius: 8px; background: var(--bg-subtle); display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <span class="badge badge-neutral" style="font-size: 10px; margin-right: 8px;">Leg {{ $index + 1 }}</span>
                            <strong style="font-size: 14px;">{{ $segment->origin_text }} → {{ $segment->destination_text }}</strong>
                        </div>
                        <div class="muted" style="font-size: 13px;">
                            📅 {{ $segment->departure_date->format('d M Y') }}
                            @if($segment->preferred_departure_time) at {{ $segment->preferred_departure_time }} @endif
                        </div>
                    </div>
                    @endforeach
                </div>

                <!-- Concierge / Special Notes -->
                @if($charterRequest->hotel_required || $charterRequest->luxury_car_required || $charterRequest->ground_transportation_required || $charterRequest->notes)
                <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border-light);">
                    <span class="muted" style="font-size: 11px; font-weight: 600; text-transform: uppercase;">Concierge Add-ons & Notes</span>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 8px;">
                        @if($charterRequest->hotel_required) <span class="badge badge-info">🏨 Hotel Stay</span> @endif
                        @if($charterRequest->luxury_car_required) <span class="badge badge-info">🚘 Luxury Car</span> @endif
                        @if($charterRequest->ground_transportation_required) <span class="badge badge-info">🚐 Ground Transport</span> @endif
                    </div>
                    @if($charterRequest->notes)
                        <div style="margin-top: 10px; font-size: 13.5px; background: var(--bg-muted); padding: 12px 16px; border-radius: 8px;" class="preserve-lines">
                            {{ $charterRequest->notes }}
                        </div>
                    @endif
                </div>
                @endif
            </section>
        </div>

        <!-- Right Column: Status Update & Chronological History -->
        <div>
            <!-- Status Update Action Card -->
            <section class="card">
                <h2>Update Status</h2>
                <form method="POST" action="{{ route('admin.charter-requests.status', $charterRequest) }}">
                    @csrf
                    @method('PATCH')
                    <div style="margin-bottom: 12px;">
                        <label for="status">Change Status</label>
                        <select id="status" name="status" required>
                            @foreach($statuses as $status)
                                <option value="{{ $status->value }}" @selected(($charterRequest->status->value ?? $charterRequest->status) === $status->value)>
                                    {{ str($status->value)->replace('-', ' ')->title() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div style="margin-bottom: 14px;">
                        <label for="notes">Internal Note / Reason</label>
                        <input id="notes" name="notes" placeholder="Reason or audit note...">
                    </div>
                    <button class="button" style="width: 100%;" type="submit">Update Enquiry Status</button>
                </form>
            </section>

            <!-- Status History Timeline Card -->
            <section class="card" style="margin-top: 20px;">
                <h2>History & Audit Trail</h2>
                <div style="display: grid; gap: 12px; margin-top: 12px;">
                    @forelse($charterRequest->statusHistories as $history)
                    <div style="padding-left: 12px; border-left: 3px solid var(--brand-blue);">
                        <div style="font-size: 13px; font-weight: 600;">
                            {{ str($history->to_status)->replace('-', ' ')->title() }}
                        </div>
                        <div class="muted" style="font-size: 11.5px;">
                            {{ $history->created_at->format('d M Y, H:i') }} · {{ $history->changedBy?->name ?? 'System' }}
                        </div>
                        @if($history->notes)
                            <div style="font-size: 12px; color: var(--text-secondary); margin-top: 2px;">
                                "{{ $history->notes }}"
                            </div>
                        @endif
                    </div>
                    @empty
                    <p class="muted" style="font-size: 13px;">No prior history.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
