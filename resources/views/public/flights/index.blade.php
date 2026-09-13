@extends('public.flights.layout')
@section('content')
<h1>Your flight requests</h1>
@forelse($quotations as $quotation)<section class="card"><h2><a href="{{ $quotation->customerUrl() }}">{{ $quotation->reference }}</a></h2><p>{{ $quotation->pickup['formatted_address'] }} → {{ $quotation->dropoff['formatted_address'] }}</p><span class="badge">{{ $quotation->status->value }}</span></section>@empty<p>No flight requests yet.</p>@endforelse
{{ $quotations->links() }}
@endsection
