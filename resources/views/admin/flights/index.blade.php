<x-layouts.app>
<div class="topbar"><h1>Flight quotations & bookings</h1>@can('pricing.override')<a class="button" href="{{ route('admin.flights.setup') }}">Configure quotation workflow</a>@endcan</div>
<form method="GET" class="filters"><label>Status <select name="status"><option value="">All statuses</option>@foreach(\App\Enums\FlightStatus::cases() as $status)<option @selected(request('status') === $status->value)>{{ $status->value }}</option>@endforeach</select></label><button class="button">Filter</button></form>
<div class="card table-scroll"><table><thead><tr><th>Reference / customer</th><th>Route / departure</th><th>Status</th><th>Payment / booking</th></tr></thead><tbody>
@forelse($quotations as $quotation)<tr><td><a href="{{ route('admin.flights.show', $quotation) }}">{{ $quotation->reference }}</a><br>{{ $quotation->customer_name }}</td><td>{{ $quotation->pickup['formatted_address'] }} → {{ $quotation->dropoff['formatted_address'] }}<br>{{ $quotation->departure_at->format('d M Y H:i') }}</td><td>{{ $quotation->status->value }}</td><td>{{ $quotation->payment?->status ?? 'No payment order' }}<br>{{ $quotation->payment?->currency }} {{ $quotation->payment?->amount }}<br>{{ $quotation->booking?->number }}</td></tr>@empty<tr><td colspan="4">No flight requests yet.</td></tr>@endforelse
</tbody></table>{{ $quotations->links() }}</div>
</x-layouts.app>
