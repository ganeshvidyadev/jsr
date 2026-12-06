<x-layouts.app title="{{ $customer->first_name }} {{ $customer->last_name }} | Customer Profile">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted"><a href="{{ route('admin.customers.index') }}" style="color: var(--text-muted);">← Customers</a> / {{ $customer->customer_number }}</div>
            <h1>{{ $customer->first_name }} {{ $customer->last_name }}</h1>
        </div>
        <div class="topbar-actions">
            <span class="badge badge-neutral" style="font-size: 13px; padding: 6px 14px;">
                {{ str($customer->customer_type->value)->replace('-', ' ')->title() }}
            </span>
            <a class="button button-secondary" href="{{ route('admin.customers.edit', $customer) }}">
                Edit Customer
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; align-items: start;">
        <div>
            <!-- Details Card -->
            <section class="card">
                <h2>Customer Details</h2>
                <dl class="detail-grid">
                    @foreach(['company' => 'Company', 'email' => 'Email', 'phone' => 'Phone', 'whatsapp' => 'WhatsApp', 'address' => 'Address', 'city' => 'City', 'state' => 'State', 'country' => 'Country', 'gst_number' => 'GST number', 'lead_source' => 'Lead source'] as $field => $label)
                        <div>
                            <dt class="muted" style="font-size: 11.5px; font-weight: 600; text-transform: uppercase;">{{ $label }}</dt>
                            <dd style="margin: 4px 0 0; font-size: 14px; font-weight: 500;">{{ $customer->$field ?: 'Not provided' }}</dd>
                        </div>
                    @endforeach
                    <div>
                        <dt class="muted" style="font-size: 11.5px; font-weight: 600; text-transform: uppercase;">Assigned to</dt>
                        <dd style="margin: 4px 0 0; font-size: 14px; font-weight: 500;">
                            @if($customer->assignedSalesUser)
                                <span class="badge badge-info">{{ $customer->assignedSalesUser->name }}</span>
                            @else
                                <span class="muted">Unassigned</span>
                            @endif
                        </dd>
                    </div>
                </dl>

                @if($customer->notes)
                <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border-light);">
                    <h3 style="font-size: 13px; text-transform: uppercase; color: var(--text-muted); margin: 0 0 8px;">Internal notes</h3>
                    <p class="preserve-lines" style="background: var(--bg-muted); padding: 12px 16px; border-radius: 8px; font-size: 13.5px; margin: 0;">{{ $customer->notes }}</p>
                </div>
                @endif
            </section>

            <!-- Bookings Card -->
            @if($bookings !== null)
            <section class="card" style="margin-top: 24px;">
                <h2>Bookings</h2>
                <div style="display: grid; gap: 8px; margin-top: 12px;">
                    @forelse($bookings as $booking)
                        <div style="padding: 10px 14px; border: 1px solid var(--border-light); border-radius: 8px; background: var(--bg-subtle); display: flex; justify-content: space-between; align-items: center; gap: 12px;">
                            <div>
                                <a href="{{ route('admin.flights.show', $booking) }}" style="font-weight: 600;">{{ $booking->reference }}</a>
                                <span class="muted" style="font-size: 12px;">· {{ $booking->booking_type->label() }} · {{ $booking->departure_at->format('d M Y') }}</span>
                            </div>
                            <span class="badge badge-neutral">{{ $booking->status->label() }}</span>
                        </div>
                    @empty
                        <p class="muted">No bookings yet.</p>
                    @endforelse
                </div>
                @if($bookings->hasPages())
                    <div style="margin-top: 12px;">{{ $bookings->withQueryString()->links() }}</div>
                @endif
            </section>
            @endif
        </div>

        <div>
            <!-- Archive Card -->
            <section class="card" style="border-left: 4px solid #ef4444;">
                <h2>Archive Customer</h2>
                <p class="muted" style="font-size: 13px;">Remove this customer from active lists. Existing bookings and financial records are retained permanently for auditing.</p>
                <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}" style="margin-top: 14px;">
                    @csrf
                    @method('DELETE')
                    <button class="button button-secondary" style="width: 100%; color: #991b1b; border-color: #fca5a5;" type="submit" onclick="return confirm('Are you sure you want to archive this customer?')">
                        Archive customer
                    </button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.app>
