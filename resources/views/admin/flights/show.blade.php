<x-layouts.app>
<div class="topbar"><h1>{{ $quotation->reference }}</h1><a href="{{ route('admin.flights.index') }}">All flight requests</a></div>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<div role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<section class="card"><h2>{{ $quotation->status->value }}</h2><p>{{ $quotation->customer_name }} · {{ $quotation->email }} · {{ $quotation->mobile }}</p><p>{{ $quotation->pickup['formatted_address'] }} → {{ $quotation->dropoff['formatted_address'] }} · {{ $quotation->departure_at->format('d M Y H:i') }}</p><p>{{ $quotation->passengers }} passengers · {{ $quotation->passenger_weight_kg }} kg passenger weight · {{ $quotation->baggage_kg }} kg baggage</p>
@if($quotation->payment)<p>Payment: {{ $quotation->payment->reference }} · {{ $quotation->payment->status }} · {{ $quotation->currency }} {{ $quotation->payment->amount }}</p><p>Order: {{ $quotation->payment->gateway_order_id }} · Gateway payment: {{ $quotation->payment->gateway_payment_id }}</p>@endif
@if($quotation->booking)<p>Booking: {{ $quotation->booking->number }} · {{ $quotation->booking->status->value }}</p>@endif
</section>
<section class="card"><h2>Assignments</h2>@foreach($quotation->assignments as $assignment)<p>{{ $assignment->operator->company_name }} · {{ $assignment->status }} · {{ $assignment->rejection_reason }}</p>@endforeach
@if(in_array($quotation->status->value,['OPERATOR_APPROVAL_PENDING','OPERATOR_REJECTED']))<form method="POST" action="{{ route('admin.flights.assign', $quotation) }}">@csrf<label>Eligible operator account<select name="operator_id" required>@foreach($operators as $operator)<option value="{{ $operator->id }}">{{ $operator->company_name }}</option>@endforeach</select></label><button class="button">Assign and queue email</button></form>@endif
</section>
<section class="card"><h2>Preserved quotation revisions</h2>@foreach($quotation->revisions as $revision)<details><summary>Revision {{ $revision->number }} · {{ $revision->kind }} · {{ $revision->currency }} {{ $revision->total }} · {{ $revision->assignment?->operator->company_name }}</summary><p>{{ $revision->notes }}</p><p>Flying: {{ $revision->flight_hours }} h · Billable: {{ $revision->billable_hours }} h · Ferry: {{ $revision->ferry_hours }} h · Hourly price {{ $revision->currency }} {{ $revision->hourly_price }}</p><table>@foreach($revision->charges() as $charge)<tr><td>{{ $charge->label }}</td><td>{{ $revision->currency }} {{ $charge->amount }}</td></tr>@endforeach</table></details>@endforeach</section>
@if($quotation->payment && !$quotation->payment->gateway_order_id)@can('payments.manage')<section class="card"><h2>Reconcile gateway order</h2><p>Find the order with receipt {{ $quotation->payment->reference }} in Razorpay. Its amount, currency and receipt will be verified before linking.</p><form method="POST" action="{{ route('admin.flights.reconcile', $quotation) }}">@csrf<label>Gateway order ID<input name="gateway_order_id" required placeholder="order_..."></label><button class="button">Verify and link order</button></form></section>@endcan @endif
@can('bookings.manage')
@if(in_array($quotation->status->value,['ESTIMATE_GENERATED','OPERATOR_APPROVAL_PENDING','OPERATOR_REJECTED','CUSTOMER_APPROVAL_PENDING','CUSTOMER_REJECTED','OPERATIONAL_CONFIRMATION_PENDING','BOOKING_CONFIRMED']))
<section class="card"><h2>Cancel request / booking</h2><form method="POST" action="{{ route('admin.flights.cancel', $quotation) }}">@csrf<label>Cancellation reason<textarea name="reason" required></textarea></label><button class="button">Cancel request</button></form></section>@endif
@endcan
@if($quotation->status->value === 'BOOKING_CANCELLED' && $quotation->payment?->paid_at)@can('refunds.manage')<section class="card"><h2>Request full refund</h2><p>{{ $quotation->currency }} {{ $quotation->payment->amount }} will be submitted to the gateway for refund.</p><form method="POST" action="{{ route('admin.flights.refund', $quotation) }}">@csrf<label>Refund reason<textarea name="reason" required></textarea></label><button class="button">Request full refund</button></form></section>@endcan @endif
<section class="card table-scroll"><h2>Email delivery & retry queue</h2><p>Run the Laravel scheduler to process pending deliveries and retries.</p><table><thead><tr><th>Recipient / message</th><th>Delivery</th><th>Action</th></tr></thead><tbody>@foreach($deliveries as $delivery)<tr><td>{{ $delivery->recipient }}<br>{{ $delivery->subject }}</td><td>{{ $delivery->sent_at ? 'Sent '.$delivery->sent_at : 'Queued' }} · {{ $delivery->attempts }} attempts<br>{{ $delivery->last_error }}</td><td><div class="email-actions"><button type="button" class="button" data-mail-preview="{{ route('admin.flights.email-preview', ['quotation' => $quotation, 'delivery' => $delivery->id]) }}" data-mail-subject="{{ $delivery->subject }}" data-mail-recipient="{{ $delivery->recipient }}" aria-haspopup="dialog" aria-controls="mail-preview-modal">View mail</button>
@can('documents.manage')<form method="POST" action="{{ route('admin.flights.resend', $quotation) }}">@csrf<input type="hidden" name="delivery_id" value="{{ $delivery->id }}"><button class="button">Resend</button></form>@endcan
</div></td></tr>@endforeach</tbody></table></section>
<section class="card table-scroll"><h2>Audit and status history</h2><table><thead><tr><th>When / actor</th><th>Action</th><th>Transition / reason</th></tr></thead><tbody>@foreach($events as $event)<tr><td>{{ $event->created_at }}<br>{{ $event->role }} · {{ $event->user_id ?? 'system / secure customer link' }}</td><td>{{ $event->action }}</td><td>{{ $event->from_status }} → {{ $event->to_status }}<br>{{ $event->reason }}</td></tr>@endforeach</tbody></table></section>
<style>
.email-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.mail-preview-modal{width:min(920px,calc(100vw - 32px));max-height:90vh;padding:24px;border:1px solid #405570;border-radius:16px;background:#0d1b2e;color:#edf4ff}
.mail-preview-modal::backdrop{background:rgb(0 0 0 / 65%)}
.mail-preview-header{display:flex;justify-content:space-between;align-items:start;gap:16px}
.mail-preview-header h2{margin:0 0 12px}
.mail-preview-meta{overflow-wrap:anywhere}
.mail-preview-frame{width:100%;height:55vh;border:0;border-radius:8px;background:white;color-scheme:light}
.mail-preview-modal [hidden]{display:none!important}
</style>
<dialog id="mail-preview-modal" class="mail-preview-modal" aria-labelledby="mail-preview-title" aria-describedby="mail-preview-description">
    <div class="mail-preview-header">
        <h2 id="mail-preview-title">Mail preview</h2>
        <form method="dialog"><button type="submit" class="button" autofocus>Close</button></form>
    </div>
    <div class="mail-preview-meta">
        <p><strong>To:</strong> <span id="mail-preview-recipient"></span></p>
        <p><strong>Subject:</strong> <span id="mail-preview-subject"></span></p>
    </div>
    <p class="muted" id="mail-preview-description">Preview using the current quotation details. Links are disabled in this preview.</p>
    <p id="mail-preview-status" role="status">Loading email…</p>
    <iframe id="mail-preview-frame" class="mail-preview-frame" title="Email body preview" sandbox="" referrerpolicy="no-referrer" hidden></iframe>
</dialog>
<script>
(() => {
    const modal = document.getElementById('mail-preview-modal');
    const frame = document.getElementById('mail-preview-frame');
    const status = document.getElementById('mail-preview-status');
    let pending = null;
    let opener = null;

    document.querySelectorAll('[data-mail-preview]').forEach(button => {
        button.addEventListener('click', async () => {
            pending?.abort();
            const controller = new AbortController();
            pending = controller;
            opener = button;
            document.getElementById('mail-preview-recipient').textContent = button.dataset.mailRecipient;
            document.getElementById('mail-preview-subject').textContent = button.dataset.mailSubject;
            frame.hidden = true;
            frame.removeAttribute('srcdoc');
            status.hidden = false;
            status.textContent = 'Loading email…';
            modal.showModal();

            try {
                const response = await fetch(button.dataset.mailPreview, {
                    headers: {Accept: 'text/html'},
                    signal: controller.signal,
                    cache: 'no-store'
                });
                if (!response.ok || response.redirected) {
                    throw new Error('Preview unavailable');
                }
                const html = await response.text();
                if (controller.signal.aborted) return;
                const preview = new DOMParser().parseFromString(html, 'text/html');
                preview.querySelectorAll('a').forEach(link => link.removeAttribute('href'));
                frame.srcdoc = '<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; style-src \'unsafe-inline\'; img-src data:; base-uri \'none\'; form-action \'none\'">' + preview.documentElement.outerHTML;
                frame.hidden = false;
                status.hidden = true;
            } catch (error) {
                if (error.name !== 'AbortError') {
                    status.textContent = 'Unable to load this email. Close the preview and try again.';
                }
            }
        });
    });
    modal.addEventListener('close', () => {
        pending?.abort();
        frame.removeAttribute('srcdoc');
        frame.hidden = true;
        opener?.focus();
    });
    modal.addEventListener('click', event => {
        if (event.target !== modal) return;
        const bounds = modal.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) {
            modal.close();
        }
    });
})();
</script>
</x-layouts.app>
