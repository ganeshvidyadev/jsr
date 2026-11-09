<x-layouts.app title="Charter Requests | AeroBroker India">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted">Bespoke Charter Management · Customer Enquiries</div>
            <h1>Charter Requests</h1>
        </div>
        <div class="topbar-actions">
            <a class="button button-secondary" href="{{ route('charter-request.create') }}" target="_blank">
                <span>+ Inbound Customer Form ↗</span>
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <section class="card" style="padding: 20px;">
        <form method="GET" class="filters" style="margin-bottom: 0;">
            <div>
                <label for="status">Filter by Status</label>
                <input id="status" name="status" value="{{ request('status') }}" placeholder="Filter status (e.g. new, reviewing)...">
            </div>
            <button class="button" type="submit">Filter</button>
            @if(request('status'))
                <a href="{{ route('admin.charter-requests.index') }}" class="button button-secondary">Clear</a>
            @endif
        </form>
    </section>

    <section class="card" style="margin-top: 20px; padding: 0; overflow: hidden;">
        <div class="table-scroll" style="margin: 0; border: none; border-radius: 0;">
            <table>
                <thead>
                    <tr>
                        <th>Request Number</th>
                        <th>Client Details</th>
                        <th>Proposed Route</th>
                        <th>Trip & Passengers</th>
                        <th>Status</th>
                        <th>Submitted At</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $request)
                    @php
                        $statusVal = $request->status->value ?? $request->status;
                        $statusBadge = match($statusVal) {
                            'confirmed', 'completed', 'accepted' => 'badge-success',
                            'reviewing', 'operator-search', 'quote-received' => 'badge-info',
                            'customer-quote-sent', 'payment-pending', 'negotiation' => 'badge-warning',
                            'cancelled', 'lost' => 'badge-danger',
                            default => 'badge-neutral',
                        };
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('admin.charter-requests.show', $request) }}" style="font-weight: 700; color: var(--brand-primary); font-size: 14px;">
                                {{ $request->request_number }}
                            </a>
                        </td>
                        <td>
                            <div style="font-weight: 600;">{{ $request->customer->first_name }} {{ $request->customer->last_name }}</div>
                            <div class="muted" style="font-size: 12px;">{{ $request->customer->email }} · {{ $request->customer->phone }}</div>
                        </td>
                        <td>
                            <div style="font-weight: 600;">
                                {{ $request->segments->first()?->origin_text }}
                                <span style="color: var(--text-muted);">→</span>
                                {{ $request->segments->first()?->destination_text }}
                            </div>
                            <div class="muted" style="font-size: 12px; margin-top: 2px;">
                                📅 {{ $request->segments->first()?->departure_date->format('d M Y') }}
                                {{ $request->segments->first()?->preferred_departure_time }}
                            </div>
                        </td>
                        <td>
                            <div style="font-size: 13px; text-transform: capitalize;">
                                {{ str($request->trip_type->value ?? $request->trip_type)->replace('-', ' ') }}
                            </div>
                            <div class="muted" style="font-size: 12px;">
                                {{ $request->total_passengers }} pax ({{ $request->adults }} ad, {{ $request->children }} ch)
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $statusBadge }}">
                                {{ str($statusVal)->replace('-', ' ')->title() }}
                            </span>
                        </td>
                        <td style="font-size: 12.5px; color: var(--text-muted);">
                            {{ $request->submitted_at->format('d M Y H:i') }}
                        </td>
                        <td style="text-align: right;">
                            <a class="button button-secondary button-sm" href="{{ route('admin.charter-requests.show', $request) }}">
                                Review Request →
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <div class="empty-state-icon">📋</div>
                                <h3>No charter requests found</h3>
                                <p>No inbound enquiries found matching your filter.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($requests->hasPages())
        <div style="padding: 16px 20px; border-top: 1px solid var(--border-light); background: var(--bg-subtle);">
            {{ $requests->links() }}
        </div>
        @endif
    </section>
</x-layouts.app>
