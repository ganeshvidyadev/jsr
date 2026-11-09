@extends('public.flights.layout')
@section('title', 'Your flight requests · JSR Aviation')
@section('content')
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <p class="eyebrow">Customer Portal</p>
        <h1 style="margin: 4px 0 0;">Your flight requests</h1>
    </div>
    <a href="{{ route('flights.create') }}" class="button">+ Plan new flight</a>
</div>

@forelse($quotations as $quotation)
<section class="card" style="display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap;">
    <div>
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 6px;">
            <h2 style="margin: 0; font-size: 19px;">
                <a href="{{ $quotation->customerUrl() }}">{{ $quotation->reference }}</a>
            </h2>
            <span class="badge">{{ str_replace('_', ' ', $quotation->status->value) }}</span>
        </div>
        <p class="route" style="font-size: 16px; margin: 4px 0;">
            {{ $quotation->pickup['formatted_address'] }} → {{ $quotation->dropoff['formatted_address'] }}
        </p>
        <p class="muted small" style="margin: 4px 0 0;">
            Travel date: {{ $quotation->departure_at->format('d M Y, H:i') }} · {{ $quotation->passengers }} passengers
        </p>
    </div>
    <div>
        <a class="button secondary" href="{{ $quotation->customerUrl() }}">View quotation & status →</a>
    </div>
</section>
@empty
<div class="card" style="text-align: center; padding: 48px 24px;">
    <p class="muted" style="margin-bottom: 20px;">You do not have any active flight requests.</p>
    <a href="{{ route('flights.create') }}" class="button">Plan your first flight</a>
</div>
@endforelse

<div style="margin-top: 24px;">
    {{ $quotations->links() }}
</div>
@endsection
