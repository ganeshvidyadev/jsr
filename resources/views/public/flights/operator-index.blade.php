@extends('public.flights.layout')
@section('title', 'Assigned flight requests · Operator Portal')
@section('content')
<div style="margin-bottom: 24px;">
    <p class="eyebrow">Operator Aviation Network</p>
    <h1 style="margin: 4px 0 0;">Assigned flight requests</h1>
    <p class="muted" style="margin-top: 6px;">Review passenger requirements, verify helicopter schedule & fleet availability, and issue quotation approvals.</p>
</div>

@forelse($assignments as $assignment)
<section class="card" style="display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap;">
    <div>
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 6px;">
            <h2 style="margin: 0; font-size: 19px;">
                @if($assignment->expires_at->isFuture())
                    <a href="{{ $assignment->reviewUrl() }}">{{ $assignment->quotation->reference }}</a>
                @else
                    <span>{{ $assignment->quotation->reference }}</span>
                    <span class="muted small">(Expired review link)</span>
                @endif
            </h2>
            <span class="badge">{{ strtoupper($assignment->status) }}</span>
        </div>
        <p class="route" style="font-size: 16px; margin: 4px 0;">
            {{ $assignment->quotation->pickup['formatted_address'] }} → {{ $assignment->quotation->dropoff['formatted_address'] }}
        </p>
        <p class="muted small" style="margin: 4px 0 0;">
            Departure: {{ $assignment->quotation->departure_at->format('d M Y, H:i') }} · {{ $assignment->quotation->passengers }} passengers · Review link valid until: {{ $assignment->expires_at->format('d M Y, H:i') }}
        </p>
    </div>
    <div>
        @if($assignment->expires_at->isFuture())
            <a class="button" href="{{ $assignment->reviewUrl() }}">Review quotation & pricing →</a>
        @else
            <span class="badge" style="background: #f1f5f9; color: #64748b;">Link expired</span>
        @endif
    </div>
</section>
@empty
<div class="card" style="text-align: center; padding: 48px 24px;">
    <p class="muted">No flight assignments currently awaiting review.</p>
</div>
@endforelse

<div style="margin-top: 24px;">
    {{ $assignments->links() }}
</div>
@endsection
