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

            <!-- Enquiries Card -->
            @if($enquiries !== null)
            <section class="card" style="margin-top: 24px;">
                <h2>Enquiries</h2>
                <div style="display: grid; gap: 8px; margin-top: 12px;">
                    @forelse($enquiries as $enquiry)
                        <div style="padding: 10px 14px; border: 1px solid var(--border-light); border-radius: 8px; background: var(--bg-subtle); display: flex; justify-content: space-between; align-items: center;">
                            <a href="{{ route('admin.charter-requests.show', $enquiry) }}" style="font-weight: 600;">
                                {{ $enquiry->request_number }}
                            </a>
                            <span class="badge badge-neutral">{{ str($enquiry->status->value)->replace('-', ' ')->title() }}</span>
                        </div>
                    @empty
                        <p class="muted">No enquiries yet.</p>
                    @endforelse
                </div>
                @if($enquiries->hasPages())
                    <div style="margin-top: 12px;">{{ $enquiries->withQueryString()->links() }}</div>
                @endif
            </section>
            @endif

            <!-- Quotations Card -->
            @if($quotations !== null)
            <section class="card" style="margin-top: 24px;">
                <h2>Quotations</h2>
                <div style="display: grid; gap: 8px; margin-top: 12px;">
                    @forelse($quotations as $quotation)
                        <div style="padding: 10px 14px; border: 1px solid var(--border-light); border-radius: 8px; background: var(--bg-subtle); display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <a href="{{ route('admin.customer-quotes.show', $quotation) }}" style="font-weight: 600;">
                                    {{ $quotation->quote_number }}
                                </a>
                                <span class="muted" style="font-size: 12px;">· Revision {{ $quotation->revision_number }}</span>
                            </div>
                            <span class="badge badge-info">{{ str($quotation->status->value)->title() }}</span>
                        </div>
                    @empty
                        <p class="muted">No quotations yet.</p>
                    @endforelse
                </div>
                @if($quotations->hasPages())
                    <div style="margin-top: 12px;">{{ $quotations->withQueryString()->links() }}</div>
                @endif
            </section>
            @endif

            <!-- Bookings Card -->
            @if($bookings !== null)
            <section class="card" style="margin-top: 24px;">
                <h2>Bookings</h2>
                <div style="display: grid; gap: 8px; margin-top: 12px;">
                    @forelse($bookings as $booking)
                        <div style="padding: 10px 14px; border: 1px solid var(--border-light); border-radius: 8px; background: var(--bg-subtle); display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong>{{ $booking->booking_number }}</strong>
                                <span class="muted" style="font-size: 12px;">· {{ $booking->currency }} {{ number_format($booking->total_amount / 100, 2) }}</span>
                            </div>
                            <span class="badge badge-success">{{ str($booking->status->value)->replace('-', ' ')->title() }}</span>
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

            <!-- Payments Card -->
            @if($payments !== null)
            <section class="card" style="margin-top: 24px;">
                <h2>Payments</h2>
                <div style="display: grid; gap: 8px; margin-top: 12px;">
                    @forelse($payments as $payment)
                        <div style="padding: 10px 14px; border: 1px solid var(--border-light); border-radius: 8px; background: var(--bg-subtle); display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong>{{ $payment->payment_reference }}</strong>
                                <span class="muted" style="font-size: 12px;">· {{ $payment->currency }} {{ number_format($payment->amount / 100, 2) }}</span>
                            </div>
                            <span class="badge badge-info">{{ str($payment->status->value)->replace('-', ' ')->title() }}</span>
                        </div>
                    @empty
                        <p class="muted">No payments yet.</p>
                    @endforelse
                </div>
                @if($payments->hasPages())
                    <div style="margin-top: 12px;">{{ $payments->withQueryString()->links() }}</div>
                @endif
            </section>
            @endif
        </div>

        <div>
            <!-- Archive Card -->
            <section class="card" style="border-left: 4px solid #ef4444;">
                <h2>Archive Customer</h2>
                <p class="muted" style="font-size: 13px;">Remove this customer from active lists. Existing enquiries, quotations and financial records are retained permanently for auditing.</p>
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
