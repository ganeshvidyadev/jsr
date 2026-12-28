<x-layouts.app title="{{ $message->subject }} | JSR Aviation">
    @include('admin.communications.partials.header', ['heading' => $message->isTrashed() ? 'Trash' : ($message->is_archived ? 'Archived' : ($message->isInbound() ? 'Inbox' : 'Sent mail'))])

    {{-- Thread Header & Gmail Action Toolbar --}}
    <section class="card" style="padding:16px 20px;margin-bottom:16px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;">
            <div style="min-width:0;">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <h2 style="margin:0;">{{ $message->subject ?: '(no subject)' }}</h2>
                    @if($thread->count() > 1)
                        <span class="badge badge-neutral">{{ $thread->count() }} messages</span>
                    @endif
                    <form method="POST" action="{{ route('admin.communications.toggle-star', $message) }}">
                        @csrf
                        <button type="submit" class="star-btn {{ $message->is_starred ? 'is-starred' : '' }}" title="{{ $message->is_starred ? 'Remove star' : 'Star message' }}">
                            {{ $message->is_starred ? '★' : '☆' }}
                        </button>
                    </form>
                </div>
                @if(! empty($message->labels))
                    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px;">
                        @foreach($message->labels as $lbl)
                            <span class="badge {{ \App\Models\CommunicationMessage::labelBadgeClass($lbl) }}">{{ $availableLabels[$lbl] ?? ucfirst($lbl) }}</span>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="mail-actions">
                @if($message->isTrashed())
                    <form method="POST" action="{{ route('admin.communications.restore', $message) }}">
                        @csrf
                        <button class="button button-secondary button-sm" type="submit">↩ Restore</button>
                    </form>
                    <form method="POST" action="{{ route('admin.communications.force-delete', $message) }}" onsubmit="return confirm('Permanently delete this message? This cannot be undone.');">
                        @csrf
                        @method('DELETE')
                        <button class="button button-secondary button-sm" type="submit" style="color:#991b1b;">Delete forever</button>
                    </form>
                @else
                    <a class="button button-sm" href="#quick-reply" onclick="window.openQuickReply?.('reply')">↩ Reply</a>
                    <a class="button button-secondary button-sm" href="{{ route('admin.communications.create', ['reply_to' => $latestMessage->id, 'mode' => 'reply_all']) }}">↩↩ Reply all</a>
                    <a class="button button-secondary button-sm" href="{{ route('admin.communications.create', ['reply_to' => $latestMessage->id, 'mode' => 'forward']) }}">↪ Forward</a>
                    @if($message->isInbound())
                        <form method="POST" action="{{ route('admin.communications.toggle-read', $message) }}">
                            @csrf
                            <button class="button button-secondary button-sm" type="submit">{{ $message->is_read ? 'Mark unread' : 'Mark read' }}</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.communications.toggle-archive', $message) }}">
                        @csrf
                        <button class="button button-secondary button-sm" type="submit">{{ $message->is_archived ? 'Move to Inbox' : '📦 Archive' }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.communications.trash.move', $message) }}">
                        @csrf
                        <button class="button button-secondary button-sm" type="submit" style="color:#991b1b;">🗑 Trash</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Label Manager --}}
        @unless($message->isTrashed())
            <details style="margin-top:12px;">
                <summary class="muted small" style="cursor:pointer;user-select:none;">🏷️ Manage labels</summary>
                <form method="POST" action="{{ route('admin.communications.labels.update', $message) }}" style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-top:10px;padding:10px 12px;background:var(--bg-subtle);border:1px solid var(--border-light);border-radius:8px;">
                    @csrf
                    @foreach($availableLabels as $labelKey => $labelName)
                        <label style="display:inline-flex;align-items:center;gap:5px;margin:0;font-size:12.5px;font-weight:500;cursor:pointer;">
                            <input type="checkbox" name="labels[]" value="{{ $labelKey }}" @checked(in_array($labelKey, $message->labels ?? [], true)) style="width:auto;">
                            <span>{{ $labelName }}</span>
                        </label>
                    @endforeach
                    <button class="button button-secondary button-sm" type="submit">Save labels</button>
                </form>
            </details>
        @endunless
    </section>

    {{-- Conversation Thread --}}
    @foreach($thread as $threadMessage)
        @php
            $isActive = $threadMessage->id === $message->id;
            $isOutbound = ! $threadMessage->isInbound();
            $outboundHtml = $threadPreviews[$threadMessage->id] ?? null;
        @endphp
        <article class="thread-card {{ $isActive ? 'is-active' : '' }}" id="msg-{{ $threadMessage->id }}">
            <div class="thread-card-header">
                <div class="muted small" style="line-height:1.65;">
                    <strong style="color:var(--text-primary);font-size:13.5px;">
                        {{ $threadMessage->from_name ? $threadMessage->from_name.' <'.$threadMessage->from_email.'>' : $threadMessage->from_email }}
                    </strong>
                    @if($isOutbound)
                        <span class="badge {{ $threadMessage->status->badge() }}" style="margin-left:6px;">{{ $threadMessage->status->label() }}</span>
                    @endif
                    <br>
                    <strong style="color:var(--text-primary);">To:</strong> {{ $threadMessage->recipientList() }}
                    @if(! empty($threadMessage->cc))
                        <br><strong style="color:var(--text-primary);">Cc:</strong> {{ implode(', ', $threadMessage->cc) }}
                    @endif
                    @if(! empty($threadMessage->bcc))
                        <br><strong style="color:var(--text-primary);">Bcc:</strong> {{ implode(', ', $threadMessage->bcc) }}
                    @endif
                    @if($threadMessage->operator)
                        <br><strong style="color:var(--text-primary);">Operator:</strong> <a href="{{ route('admin.operators.show', $threadMessage->operator) }}">{{ $threadMessage->operator->company_name }}</a>
                    @endif
                    @if($threadMessage->sender)
                        <br><strong style="color:var(--text-primary);">Sent by:</strong> {{ $threadMessage->sender->name }}
                    @endif
                </div>
                <div style="text-align:right;white-space:nowrap;">
                    <div class="muted small">{{ $threadMessage->effectiveDate()->format('d M Y, H:i') }} IST</div>
                    <div style="display:flex;gap:6px;justify-content:flex-end;margin-top:6px;flex-wrap:wrap;">
                        @if($isOutbound)
                            <button type="button" class="button button-subtle button-sm" data-toggle-view="{{ $threadMessage->id }}">Plain text</button>
                            @if($threadMessage->status === \App\Enums\MessageStatus::Failed)
                                <form method="POST" action="{{ route('admin.communications.retry', $threadMessage) }}">
                                    @csrf
                                    <button class="button button-secondary button-sm" type="submit">Retry</button>
                                </form>
                            @endif
                        @endif
                        <a class="button button-subtle button-sm" href="{{ route('admin.communications.create', ['reply_to' => $threadMessage->id, 'mode' => 'reply']) }}" title="Reply to this message in full editor">↩</a>
                    </div>
                </div>
            </div>

            <div class="thread-card-body">
                @if($threadMessage->error)
                    <div class="alert alert-danger" style="margin-bottom:14px;">{{ $threadMessage->error }}</div>
                @endif

                <div data-html-pane="{{ $threadMessage->id }}">
                    @if($threadMessage->isInbound() && $threadMessage->body_html)
                        <iframe class="mail-frame" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" title="Email content" srcdoc="{{ '<base target="_blank">'.$threadMessage->body_html }}" onload="try { this.style.height = Math.min(1400, Math.max(200, this.contentDocument.body.scrollHeight + 30)) + 'px'; } catch (e) {}"></iframe>
                    @elseif($isOutbound && $outboundHtml)
                        <iframe class="mail-frame" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" title="Sent email preview" srcdoc="{{ '<base target="_blank">'.$outboundHtml }}" onload="try { this.style.height = Math.min(1600, Math.max(280, this.contentDocument.body.scrollHeight + 30)) + 'px'; } catch (e) {}"></iframe>
                    @else
                        <div class="preserve-lines">{{ $threadMessage->body_text }}</div>
                    @endif
                </div>

                @if($isOutbound)
                    <div data-text-pane="{{ $threadMessage->id }}" hidden class="preserve-lines" style="padding:14px;background:var(--bg-subtle);border:1px solid var(--border-light);border-radius:8px;">{{ $threadMessage->body_text }}</div>
                @endif

                @if($threadMessage->attachments->isNotEmpty())
                    <div class="mail-attachments">
                        @foreach($threadMessage->attachments as $attachment)
                            <a href="{{ route('admin.communications.attachments.download', [$threadMessage, $attachment]) }}" class="attachment-chip">
                                <span>📎</span>
                                <span>{{ $attachment->filename }}</span>
                                <span class="muted" style="font-size:11px;">({{ $attachment->humanSize() }})</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </article>
    @endforeach

    {{-- Inline Gmail-style Quick Reply --}}
    @unless($message->isTrashed())
        <section class="quick-reply-card" id="quick-reply">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <strong style="font-size:14px;">Quick Reply</strong>
                    <button type="button" class="button button-secondary button-sm" id="qr-mode-reply">Reply</button>
                    <button type="button" class="button button-subtle button-sm" id="qr-mode-all">Reply all</button>
                </div>
                <a class="muted small" href="{{ route('admin.communications.create', ['reply_to' => $latestMessage->id, 'mode' => 'reply']) }}">Open full editor / templates ↗</a>
            </div>

            <form method="POST" action="{{ route('admin.communications.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="recipient_type" value="custom">
                <input type="hidden" name="reply_to_id" value="{{ $latestMessage->id }}">
                <input type="hidden" name="redirect_to_thread" value="1">
                <input type="hidden" name="subject" value="{{ \Illuminate\Support\Str::startsWith((string) $latestMessage->subject, 'Re:') ? $latestMessage->subject : 'Re: '.$latestMessage->subject }}">

                <div class="form-grid" style="margin-bottom:12px;">
                    @if($mailAccounts->isNotEmpty())
                        <div>
                            <label for="qr_mail_account_id">From</label>
                            <select id="qr_mail_account_id" name="mail_account_id">
                                @foreach($mailAccounts as $acc)
                                    <option value="{{ $acc->id }}" @selected($defaultReplyAccountId === $acc->id)>{{ $acc->displayName() }} &lt;{{ $acc->email }}&gt;</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label for="qr_recipients">To *</label>
                        <input id="qr_recipients" name="recipients" required value="{{ $replyDefaults['to'] }}">
                    </div>
                    <div>
                        <label for="qr_cc">Cc</label>
                        <input id="qr_cc" name="cc" value="{{ $replyDefaults['cc'] }}" placeholder="Optional">
                    </div>
                    <div>
                        <label for="qr_bcc">Bcc</label>
                        <input id="qr_bcc" name="bcc" placeholder="Optional">
                    </div>
                </div>

                <div>
                    <label for="qr_body" class="sr-only">Reply message</label>
                    <textarea id="qr_body" name="body" rows="5" required placeholder="Write your reply..."></textarea>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-top:12px;">
                    <div>
                        <label for="qr_attachments" class="button button-secondary button-sm" style="margin:0;cursor:pointer;">📎 Attach files</label>
                        <input id="qr_attachments" name="attachments[]" type="file" multiple hidden>
                        <span id="qr-file-names" class="muted small" style="margin-left:8px;"></span>
                    </div>
                    <div style="display:flex;gap:8px;">
                        <button type="submit" name="action" value="draft" class="button button-secondary button-sm">Save draft</button>
                        <button type="submit" name="action" value="send" class="button button-sm">Send reply</button>
                    </div>
                </div>
            </form>
        </section>
    @endunless

    <p style="margin-top:18px;">
        <a href="{{ $message->isTrashed() ? route('admin.communications.trash') : ($message->is_archived ? route('admin.communications.archive') : ($message->isInbound() ? route('admin.communications.inbox') : route('admin.communications.sent'))) }}">← Back to {{ $message->isTrashed() ? 'trash' : ($message->is_archived ? 'archive' : ($message->isInbound() ? 'inbox' : 'sent mail')) }}</a>
    </p>

    @push('scripts')
    <script>
        (() => {
            document.querySelectorAll('[data-toggle-view]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = btn.dataset.toggleView;
                    const htmlPane = document.querySelector(`[data-html-pane="${id}"]`);
                    const textPane = document.querySelector(`[data-text-pane="${id}"]`);
                    if (!htmlPane || !textPane) return;
                    const showingText = !textPane.hidden;
                    textPane.hidden = showingText;
                    htmlPane.hidden = !showingText;
                    btn.textContent = showingText ? 'Plain text' : 'Designed HTML';
                });
            });

            const replyData = {
                reply: @json($replyDefaults),
                reply_all: @json($replyAllDefaults),
            };
            const toInput = document.getElementById('qr_recipients');
            const ccInput = document.getElementById('qr_cc');
            const bodyInput = document.getElementById('qr_body');
            const btnReply = document.getElementById('qr-mode-reply');
            const btnAll = document.getElementById('qr-mode-all');

            window.openQuickReply = (mode) => {
                const cfg = replyData[mode] || replyData.reply;
                if (toInput) toInput.value = cfg.to || '';
                if (ccInput) ccInput.value = cfg.cc || '';
                if (btnReply && btnAll) {
                    btnReply.classList.toggle('button-secondary', mode === 'reply');
                    btnReply.classList.toggle('button-subtle', mode !== 'reply');
                    btnAll.classList.toggle('button-secondary', mode === 'reply_all');
                    btnAll.classList.toggle('button-subtle', mode !== 'reply_all');
                }
                setTimeout(() => bodyInput?.focus(), 60);
            };

            btnReply?.addEventListener('click', () => window.openQuickReply('reply'));
            btnAll?.addEventListener('click', () => window.openQuickReply('reply_all'));

            const fileInput = document.getElementById('qr_attachments');
            const fileNames = document.getElementById('qr-file-names');
            fileInput?.addEventListener('change', () => {
                if (!fileNames) return;
                const names = Array.from(fileInput.files || []).map((f) => f.name);
                fileNames.textContent = names.length ? names.join(', ') : '';
            });

            document.addEventListener('keydown', (e) => {
                if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName) || document.activeElement?.isContentEditable) return;
                if (e.key === 'r' && bodyInput) {
                    e.preventDefault();
                    document.getElementById('quick-reply')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    bodyInput.focus();
                }
            });
        })();
    </script>
    @endpush
</x-layouts.app>
