<x-layouts.app title="{{ $message->subject }} | JSR Aviation">
    @include('admin.communications.partials.header', ['heading' => $message->isInbound() ? 'Inbox' : 'Sent mail'])

    <section class="card">
        <div class="mail-head">
            <div>
                <h2 style="margin: 0 0 8px;">{{ $message->subject }}</h2>
                <div class="muted small">
                    <strong style="color: var(--text-primary);">From:</strong> {{ $message->from_name ? $message->from_name.' <'.$message->from_email.'>' : $message->from_email }}<br>
                    <strong style="color: var(--text-primary);">To:</strong> {{ $message->recipientList() }}
                    @if($message->cc)<br><strong style="color: var(--text-primary);">Cc:</strong> {{ implode(', ', $message->cc) }}@endif
                    <br><strong style="color: var(--text-primary);">Date:</strong> {{ ($message->received_at ?? $message->sent_at ?? $message->created_at)->format('d M Y, H:i') }} IST
                    @if($message->operator)<br><strong style="color: var(--text-primary);">Operator:</strong> <a href="{{ route('admin.operators.show', $message->operator) }}">{{ $message->operator->company_name }}</a>@endif
                    @if($message->sender)<br><strong style="color: var(--text-primary);">Sent by:</strong> {{ $message->sender->name }}@endif
                </div>
            </div>
            <div class="mail-actions">
                @if($message->isInbound())
                    <a class="button" href="{{ route('admin.communications.create', ['reply_to' => $message->id]) }}">↩ Reply</a>
                    <form method="POST" action="{{ route('admin.communications.toggle-read', $message) }}">
                        @csrf
                        <button class="button button-secondary" type="submit">{{ $message->is_read ? 'Mark unread' : 'Mark read' }}</button>
                    </form>
                @else
                    <span class="badge {{ $message->status->badge() }}">{{ $message->status->label() }}</span>
                    @if($message->status === \App\Enums\MessageStatus::Failed)
                        <form method="POST" action="{{ route('admin.communications.retry', $message) }}">
                            @csrf
                            <button class="button button-secondary button-sm" type="submit">Retry</button>
                        </form>
                    @endif
                @endif
            </div>
        </div>

        @if($message->error)
            <div class="alert alert-danger" style="margin-top: 16px;">{{ $message->error }}</div>
        @endif

        <div class="mail-body">
            @if($message->isInbound() && $message->body_html)
                <iframe class="mail-frame" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" title="Email content" srcdoc="{{ '<base target="_blank">'.$message->body_html }}" onload="try { this.style.height = Math.min(1400, Math.max(240, this.contentDocument.body.scrollHeight + 30)) + 'px'; } catch (e) {}"></iframe>
            @else
                <div class="preserve-lines">{{ $message->body_text }}</div>
            @endif
        </div>

        @if($message->replyTo)
            <p class="muted small" style="margin-top: 16px;">In reply to <a href="{{ route('admin.communications.show', $message->replyTo) }}">{{ $message->replyTo->subject }}</a></p>
        @endif
    </section>

    <p><a href="{{ $message->isInbound() ? route('admin.communications.inbox') : route('admin.communications.sent') }}">← Back to {{ $message->isInbound() ? 'inbox' : 'sent mail' }}</a></p>
</x-layouts.app>
