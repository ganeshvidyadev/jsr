@extends('public.flights.layout')
@section('content')
<h1>Assigned flight requests</h1>
@forelse($assignments as $assignment)<section class="card"><h2>@if($assignment->expires_at->isFuture())<a href="{{ $assignment->reviewUrl() }}">{{ $assignment->quotation->reference }}</a>@else{{ $assignment->quotation->reference }} · Link expired; contact administration@endif</h2><p>{{ $assignment->quotation->pickup['formatted_address'] }} → {{ $assignment->quotation->dropoff['formatted_address'] }}</p><span class="badge">{{ $assignment->status }}</span></section>@empty<p>No assigned requests.</p>@endforelse
{{ $assignments->links() }}
@endsection
