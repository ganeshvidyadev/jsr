@extends('public.flights.layout')
@section('title', $quotation->reference)
@section('content')
<p class="eyebrow">Quotation {{ $quotation->reference }}</p>
<h1>{{ $revision->kind === 'estimate' ? 'Your estimated quotation' : 'Your operator-reviewed quotation' }}</h1>
<p><span class="badge">{{ $quotation->status->label() }}</span>@if($quotation->aircraftType) · {{ $quotation->aircraftType->name }}@endif</p>
@if($quotation->status->value === 'BOOKING_CONFIRMED')<p class="success">Booking confirmed by {{ $quotation->approvedRevision->assignment->operator->company_name }}. Your final booking package is ready below.</p>
@elseif($quotation->payment?->paid_at && !in_array($quotation->status->value, ['BOOKING_CANCELLED','REFUND_PENDING','PAYMENT_REFUNDED']))<p class="notice">Payment received. Your booking is awaiting final operational confirmation and is not yet confirmed.</p>
@elseif($quotation->status->value === 'OPERATOR_APPROVAL_PENDING')<p class="notice">Operator approval is pending. We will email you when the final quotation is ready. No payment is due yet.</p>@endif
<section class="card">@include('public.flights.breakdown')</section>
@php
    $termsAircraft = $revision->aircraft ?? $quotation->aircraft;
    $bookingTerms = !empty($revision->snapshot['booking_terms']) ? $revision->snapshot['booking_terms'] : ($termsAircraft?->resolvedBookingTerms() ?? []);
    $cancellationSlabs = !empty($revision->snapshot['cancellation_slabs']) ? $revision->snapshot['cancellation_slabs'] : ($termsAircraft?->resolvedCancellationSlabs() ?? []);
    $cancellationPolicy = ($revision->snapshot['cancellation_policy'] ?? null) ?: $termsAircraft?->resolvedCancellationPolicy();
@endphp
@if(!empty($bookingTerms) || !empty($cancellationSlabs) || filled($cancellationPolicy))
<section class="card">
    <h2>Booking Terms &amp; Cancellation Policy</h2>
    @include('partials.booking-terms-and-cancellation', [
        'bookingTerms' => $bookingTerms,
        'cancellationSlabs' => $cancellationSlabs,
        'cancellationPolicy' => $cancellationPolicy,
    ])
</section>
@endif
<p class="notice">{{ \App\Services\FlightEstimateService::DISCLAIMER }}</p>
@if($revision->notes)<section class="card"><h2>Operator notes</h2><p class="preserve">{{ $revision->notes }}</p></section>@endif
@if($revision->valid_until)<p><strong>Quotation valid until {{ $revision->valid_until->format('d M Y, H:i') }} (IST)</strong></p>@endif
@if($quotation->status->value === 'ESTIMATE_GENERATED')
<div class="actions"><a class="button secondary" href="{{ URL::temporarySignedRoute('flights.modify', now()->addHour(), ['quotation' => $quotation]) }}">Modify Request</a>
<form method="POST" action="{{ URL::temporarySignedRoute('flights.submit', now()->addHour(), ['quotation' => $quotation]) }}">@csrf<button>Continue for Booking →</button></form></div>
<p class="small muted">Continue sends your request for operator approval. It does not collect payment.</p>
@endif
@if($quotation->status->value === 'CUSTOMER_APPROVAL_PENDING' && $revision->valid_until->isFuture())
<section class="card" id="accept-booking"><h2>Ready to proceed?</h2><p>Your booking is not confirmed until payment succeeds and the operator receives and confirms the final booking request. Before proceeding, please review our <a href="{{ route('terms') }}#cancellation-refund" style="text-decoration: underline;">Cancellation &amp; Refund Policy</a> and <a href="{{ route('terms') }}" style="text-decoration: underline;">Terms &amp; Conditions</a>.</p>
<form method="POST" action="{{ URL::temporarySignedRoute('flights.accept', $revision->valid_until, ['quotation' => $quotation]) }}">@csrf<input type="hidden" name="revision_id" value="{{ $revision->id }}"><button>Accept and Continue to Payment</button></form>
<details><summary>Reject Quotation</summary><form method="POST" action="{{ URL::temporarySignedRoute('flights.reject', $revision->valid_until, ['quotation' => $quotation]) }}">@csrf<input type="hidden" name="revision_id" value="{{ $revision->id }}"><label for="reason">Reason</label><textarea name="reason" id="reason" required></textarea><div class="actions"><button class="secondary">Reject Quotation</button></div></form></details></section>
@elseif($quotation->status->value === 'CUSTOMER_APPROVAL_PENDING')<p class="notice">This quotation has expired. Contact the booking team for a revised offer.</p>@endif
@if($quotation->payment && !$quotation->payment->paid_at && $quotation->payment->gateway_order_id && $revision->valid_until->isFuture() && in_array($quotation->status->value, ['PAYMENT_PENDING','PAYMENT_FAILED']))
<section class="card"><h2>Secure payment</h2><p class="total">{{ $quotation->payment->currency }} {{ number_format($quotation->payment->amount, 2) }}</p><p class="small muted" style="margin-bottom: 14px;">All flights are operated by independent DGCA-approved NSOP carriers and remain subject to operator approval, weather and required clearances. Please review the <a href="{{ route('terms') }}#cancellation-refund" style="text-decoration: underline;">Cancellation &amp; Refund Policy</a> and <a href="{{ route('terms') }}" style="text-decoration: underline;">Terms &amp; Conditions</a> before paying.</p><button type="button" id="pay-button">Pay securely with Razorpay</button><p id="payment-message" role="status" class="muted">Your card details are handled by the payment gateway.</p>
<form id="razorpay-verify-form" method="POST" action="{{ URL::temporarySignedRoute('flights.verify-payment', $revision->valid_until, ['quotation' => $quotation]) }}" style="display:none;">
    @csrf
    <input type="hidden" name="razorpay_order_id" id="rzp-order-id">
    <input type="hidden" name="razorpay_payment_id" id="rzp-payment-id">
    <input type="hidden" name="razorpay_signature" id="rzp-signature">
</form>
</section>
@elseif($quotation->payment && !$quotation->payment->paid_at)<p class="notice">Payment is awaiting verification or order reconciliation. Contact the booking team if you need assistance. Do not send a second payment.</p>@endif
@if($quotation->booking_number)
<section class="card"><h2>Booking {{ $quotation->booking_number }}</h2><p>Status: {{ $quotation->status->label() }}</p><div class="actions">
@foreach(['receipt' => 'Payment receipt', 'invoice' => 'Invoice'] as $kind => $label)<a class="button secondary" href="{{ URL::temporarySignedRoute('flights.document', now()->addMinutes(30), ['quotation' => $quotation, 'kind' => $kind]) }}">{{ $label }} (PDF)</a>@endforeach
@if($quotation->status->value === 'BOOKING_CONFIRMED')<a class="button" href="{{ URL::temporarySignedRoute('flights.document', now()->addMinutes(30), ['quotation' => $quotation, 'kind' => 'package']) }}">Final booking package (PDF)</a>@endif
</div></section>@endif
@if($documents->isNotEmpty())<section class="card"><h2>Supporting documents</h2>@foreach($documents as $document)<p><a href="{{ URL::temporarySignedRoute('flights.supporting', now()->addMinutes(30), ['quotation' => $quotation, 'document' => $document->id]) }}">{{ $document->name }}</a></p>@endforeach</section>@endif
@endsection
@section('scripts')
@if($quotation->payment && !$quotation->payment->paid_at && $quotation->payment->gateway_order_id && $revision->valid_until->isFuture() && in_array($quotation->status->value, ['PAYMENT_PENDING','PAYMENT_FAILED']))
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.getElementById('pay-button').addEventListener('click', () => {
    if (typeof Razorpay === 'undefined') { document.getElementById('payment-message').textContent = 'Payment gateway could not load. Please try again later.'; return; }
    const checkout = new Razorpay({
        key: @json(config('services.razorpay.key_id')),
        order_id: @json($quotation->payment->gateway_order_id),
        amount: @json(\App\Services\FlightMoney::minor($quotation->payment->amount)),
        currency: @json($quotation->payment->currency),
        name: 'JSR Aviation',
        description: @json($quotation->reference),
        prefill: {name: @json($quotation->customer_name),email: @json($quotation->email),contact: @json($quotation->mobile)},
        handler: function (response) {
            document.getElementById('payment-message').textContent = 'Verifying payment with JSR Aviation...';
            document.getElementById('pay-button').disabled = true;
            document.getElementById('rzp-order-id').value = response.razorpay_order_id || '';
            document.getElementById('rzp-payment-id').value = response.razorpay_payment_id || '';
            document.getElementById('rzp-signature').value = response.razorpay_signature || '';
            document.getElementById('razorpay-verify-form').submit();
        },
        theme: {color: '#b79251'}
    });
    checkout.open();
});
</script>
@endif
@endsection
