<x-layouts.app title="Compose Email | JSR Aviation">
    @include('admin.communications.partials.header', ['heading' => $original ? 'Reply' : 'Compose email'])

    @if($errors->any())
        <div class="alert alert-danger">
            <div>
                <strong>Please fix the following:</strong>
                <ul style="margin: 6px 0 0; padding-left: 18px;">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        </div>
    @endif

    <section class="card">
        <form method="POST" action="{{ route('admin.communications.store') }}" id="compose-form">
            @csrf
            @if($original)
                <input type="hidden" name="reply_to_id" value="{{ $original->id }}">
            @endif

            @php $recipientType = old('recipient_type', $prefill['recipient_type']); @endphp
            <fieldset class="choice-group">
                <legend>Send to</legend>
                <label class="choice">
                    <input type="radio" name="recipient_type" value="custom" @checked($recipientType !== 'operators')>
                    <span><strong>Email addresses</strong><small>One or more addresses, separated by commas or new lines. Each person gets their own copy.</small></span>
                </label>
                <label class="choice">
                    <input type="radio" name="recipient_type" value="operators" @checked($recipientType === 'operators') @disabled($operatorRecipientCount === 0)>
                    <span><strong>All helicopter operators</strong><small>{{ $operatorRecipientCount }} {{ \Illuminate\Support\Str::plural('operator', $operatorRecipientCount) }} with an email address. Each operator gets a separate email.</small></span>
                </label>
            </fieldset>

            <div class="form-grid" style="margin-top: 18px;">
                <div class="full-width" data-recipient-field>
                    <label for="recipients">To *</label>
                    <textarea id="recipients" name="recipients" rows="2" style="min-height: 64px;" placeholder="ops@operator.com, bookings@heli.in">{{ old('recipients', $prefill['recipients']) }}</textarea>
                </div>
                <div class="full-width">
                    <label for="cc">Cc</label>
                    <input id="cc" name="cc" value="{{ old('cc') }}" placeholder="Optional">
                </div>
                <div class="full-width">
                    <label for="subject">Subject *</label>
                    <input id="subject" name="subject" required maxlength="255" value="{{ old('subject', $prefill['subject']) }}">
                </div>
                <div class="full-width">
                    <label for="body">Message *</label>
                    <textarea id="body" name="body" rows="12" required maxlength="20000">{{ old('body', $prefill['body']) }}</textarea>
                </div>
            </div>

            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <a class="button button-secondary" href="{{ $original ? route('admin.communications.show', $original) : route('admin.communications.inbox') }}">Cancel</a>
                <button class="button" type="submit" id="send-button">Send email</button>
            </div>
        </form>
    </section>

    <script>
        (() => {
            const form = document.getElementById('compose-form');
            const field = form.querySelector('[data-recipient-field]');
            const recipients = document.getElementById('recipients');
            const button = document.getElementById('send-button');
            const operatorCount = {{ (int) $operatorRecipientCount }};
            const sync = () => {
                const bulk = form.querySelector('input[name="recipient_type"]:checked')?.value === 'operators';
                field.hidden = bulk;
                recipients.required = !bulk;
                button.textContent = bulk ? `Send to ${operatorCount} operators` : 'Send email';
            };
            form.querySelectorAll('input[name="recipient_type"]').forEach((radio) => radio.addEventListener('change', sync));
            form.addEventListener('submit', () => { button.disabled = true; button.textContent = 'Sending…'; });
            sync();
        })();
    </script>
</x-layouts.app>
