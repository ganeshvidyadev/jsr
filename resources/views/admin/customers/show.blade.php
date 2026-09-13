<x-layouts.app title="{{ $customer->first_name }} {{ $customer->last_name }}">
    <div class="topbar"><div><span class="muted">{{ $customer->customer_number }}</span><h1>{{ $customer->first_name }} {{ $customer->last_name }}</h1></div><a class="button" href="{{ route('admin.customers.edit', $customer) }}">Edit customer</a></div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    <section class="card">
        <h2>Customer details</h2><dl class="detail-grid">
        @foreach(['company' => 'Company', 'email' => 'Email', 'phone' => 'Phone', 'whatsapp' => 'WhatsApp', 'address' => 'Address', 'city' => 'City', 'state' => 'State', 'country' => 'Country', 'gst_number' => 'GST number', 'lead_source' => 'Lead source'] as $field => $label)
            <div><dt class="muted">{{ $label }}</dt><dd>{{ $customer->$field ?: 'Not provided' }}</dd></div>
        @endforeach
        <div><dt class="muted">Assigned to</dt><dd>{{ $customer->assignedSalesUser?->name ?? 'Unassigned' }}</dd></div>
        </dl><h3>Internal notes</h3><p class="preserve-lines">{{ $customer->notes ?: 'No notes recorded.' }}</p>
    </section>
    @if($enquiries !== null)<section class="card"><h2>Enquiries</h2>@forelse($enquiries as $enquiry)<p><a href="{{ route('admin.charter-requests.show', $enquiry) }}">{{ $enquiry->request_number }}</a> · {{ str($enquiry->status->value)->replace('-', ' ')->title() }}</p>@empty<p class="muted">No enquiries yet.</p>@endforelse{{ $enquiries->withQueryString()->links() }}</section>@endif
    @if($quotations !== null)<section class="card"><h2>Quotations</h2>@forelse($quotations as $quotation)<p><a href="{{ route('admin.customer-quotes.show', $quotation) }}">{{ $quotation->quote_number }}</a> · Revision {{ $quotation->revision_number }} · {{ str($quotation->status->value)->title() }}</p>@empty<p class="muted">No quotations yet.</p>@endforelse{{ $quotations->withQueryString()->links() }}</section>@endif
    @if($bookings !== null)<section class="card"><h2>Bookings</h2>@forelse($bookings as $booking)<p>{{ $booking->booking_number }} · {{ str($booking->status->value)->replace('-', ' ')->title() }} · {{ $booking->currency }} {{ number_format($booking->total_amount / 100, 2) }}</p>@empty<p class="muted">No bookings yet.</p>@endforelse{{ $bookings->withQueryString()->links() }}</section>@endif
    @if($payments !== null)<section class="card"><h2>Payments</h2>@forelse($payments as $payment)<p>{{ $payment->payment_reference }} · {{ $payment->currency }} {{ number_format($payment->amount / 100, 2) }} · {{ str($payment->status->value)->replace('-', ' ')->title() }}</p>@empty<p class="muted">No payments yet.</p>@endforelse{{ $payments->withQueryString()->links() }}</section>@endif
    <section class="card"><h2>Archive customer</h2><p class="muted">Remove this customer from active lists. Existing enquiries and financial records are retained.</p><form method="POST" action="{{ route('admin.customers.destroy', $customer) }}">@csrf @method('DELETE')<button class="button">Archive customer</button></form></section>
</x-layouts.app>
