@php
    $folder = $folder ?? 'inbox';
    $heading = $heading ?? 'Inbox';
    $showSync = $showSync ?? ($folder === 'inbox');
    $currentRoute = match ($folder) {
        'starred' => 'admin.communications.starred',
        'archive' => 'admin.communications.archive',
        'trash' => 'admin.communications.trash',
        default => 'admin.communications.inbox',
    };
@endphp
<x-layouts.app title="{{ $heading }} | JSR Aviation">
    @include('admin.communications.partials.header', ['heading' => $heading, 'showSync' => $showSync])

    <section class="card card-flush">
        <form method="GET" action="{{ route($currentRoute) }}" class="filters filters-inline">
            <div>
                <label for="search">Search</label>
                <input id="search" name="search" type="search" value="{{ request('search') }}" placeholder="Sender, recipient, subject, or text">
            </div>
            @if($folder === 'inbox')
                <div>
                    <label for="filter">Show</label>
                    <select id="filter" name="filter">
                        <option value="">All mail</option>
                        <option value="unread" @selected(request('filter') === 'unread')>Unread only</option>
                        <option value="read" @selected(request('filter') === 'read')>Read only</option>
                        <option value="starred" @selected(request('filter') === 'starred')>Starred</option>
                        <option value="attachments" @selected(request('filter') === 'attachments')>Has attachment</option>
                    </select>
                </div>
            @endif
            @if($folder !== 'trash')
                <div>
                    <label for="label">Label</label>
                    <select id="label" name="label">
                        <option value="">All labels</option>
                        @foreach(\App\Models\CommunicationMessage::AVAILABLE_LABELS as $labelKey => $labelName)
                            <option value="{{ $labelKey }}" @selected(request('label') === $labelKey)>{{ $labelName }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div style="display: flex; gap: 8px; align-items: flex-end;">
                <button class="button" type="submit">Apply</button>
                @if(request()->hasAny(['search', 'filter', 'label']))
                    <a href="{{ route($currentRoute) }}" class="button button-secondary">Clear</a>
                @endif
                @if($folder === 'trash' && $messages->isNotEmpty())
                    <button type="submit" form="empty-trash-form" class="button button-secondary" style="color:#991b1b;">Empty Trash</button>
                @endif
            </div>
        </form>

        @if($folder === 'trash' && $messages->isNotEmpty())
            <form id="empty-trash-form" method="POST" action="{{ route('admin.communications.trash.empty') }}" onsubmit="return confirm('Permanently delete all messages in Trash?');" hidden>
                @csrf
            </form>
        @endif

        @if($messages->isEmpty())
            <div class="empty-state">
                <div class="empty-state-icon">{{ match ($folder) { 'starred' => '⭐', 'archive' => '📦', 'trash' => '🗑️', default => '📭' } }}</div>
                <h3>No messages</h3>
                <p>
                    @if($folder === 'starred')
                        Star important conversations so you can find them quickly here.
                    @elseif($folder === 'archive')
                        Archived messages live here out of your inbox.
                    @elseif($folder === 'trash')
                        Trash is empty.
                    @else
                        New emails to {{ config('mail.from.address') }} appear here. The inbox checks for new mail every 5 minutes.
                    @endif
                </p>
            </div>
        @else
            <form id="bulk-action-form" method="POST" action="{{ route('admin.communications.bulk-action') }}">
                @csrf
                <div id="bulk-bar" class="mail-bulk-bar">
                    <strong id="bulk-count">0 selected</strong>
                    <select name="action" required style="width:auto;padding:5px 10px;font-size:12.5px;">
                        @if($folder === 'trash')
                            <option value="restore">Restore</option>
                            <option value="delete">Delete permanently</option>
                        @else
                            <option value="read">Mark read</option>
                            <option value="unread">Mark unread</option>
                            <option value="star">Add star</option>
                            <option value="unstar">Remove star</option>
                            @if($folder === 'archive')
                                <option value="unarchive">Move to Inbox</option>
                            @else
                                <option value="archive">Archive</option>
                            @endif
                            <option value="trash">Move to Trash</option>
                        @endif
                    </select>
                    <button class="button button-sm" type="submit">Apply</button>
                </div>
            </form>

            <div class="table-scroll">
                <table class="mail-table">
                    <thead>
                        <tr>
                            <th style="width: 34px;"><input type="checkbox" id="select-all-mail" aria-label="Select all messages" style="width:auto;"></th>
                            <th style="width: 34px;"><span class="sr-only">Star</span></th>
                            <th>From / To</th>
                            <th>Subject</th>
                            <th>Received</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($messages as $message)
                            <tr class="{{ $message->is_read ? '' : 'is-unread' }}">
                                <td>
                                    <input type="checkbox" form="bulk-action-form" name="message_ids[]" value="{{ $message->id }}" class="mail-row-check" aria-label="Select message {{ $message->subject }}" style="width:auto;">
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.communications.toggle-star', $message) }}">
                                        @csrf
                                        <button type="submit" class="star-btn {{ $message->is_starred ? 'is-starred' : '' }}" title="{{ $message->is_starred ? 'Remove star' : 'Star message' }}" aria-label="{{ $message->is_starred ? 'Remove star' : 'Star message' }}">
                                            {{ $message->is_starred ? '★' : '☆' }}
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <div style="display:flex;align-items:center;gap:6px;">
                                        @unless($message->is_read)<span class="unread-dot" title="Unread"></span>@endunless
                                        <a href="{{ route('admin.communications.show', $message) }}" class="mail-link">
                                            {{ $message->isInbound() ? ($message->from_name ?: $message->from_email) : 'To: '.$message->recipientList() }}
                                        </a>
                                    </div>
                                    @if($message->isInbound() && $message->from_name)
                                        <div class="muted small">{{ $message->from_email }}</div>
                                    @endif
                                    @if($message->mailAccount && ! ($activeAccountId ?? null))
                                        <div class="muted" style="font-size:11px;">{{ $message->mailAccount->email }}</div>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('admin.communications.show', $message) }}" class="mail-link">{{ $message->subject ?: '(no subject)' }}</a>
                                    @if(($message->replies_count ?? 0) > 0)
                                        <span class="mail-thread-count" title="Replies in thread">{{ $message->replies_count + 1 }}</span>
                                    @endif
                                    @if($message->attachments->isNotEmpty())
                                        <span title="{{ $message->attachments->count() }} attachment(s)" style="margin-left:4px;">📎</span>
                                    @endif
                                    @if(! empty($message->labels))
                                        <span class="mail-labels">
                                            @foreach($message->labels as $lbl)
                                                <span class="badge mail-label-chip {{ \App\Models\CommunicationMessage::labelBadgeClass($lbl) }}">{{ \App\Models\CommunicationMessage::AVAILABLE_LABELS[$lbl] ?? ucfirst($lbl) }}</span>
                                            @endforeach
                                        </span>
                                    @endif
                                    <div class="muted small">{{ $message->excerpt(90) }}</div>
                                </td>
                                <td style="white-space: nowrap;">{{ $message->effectiveDate()->format('d M Y, H:i') }} IST</td>
                                <td>
                                    <div class="mail-row-actions">
                                        @if($folder === 'trash')
                                            <form method="POST" action="{{ route('admin.communications.restore', $message) }}">
                                                @csrf
                                                <button class="button button-secondary button-sm" type="submit">Restore</button>
                                            </form>
                                        @else
                                            <a href="{{ route('admin.communications.create', ['reply_to' => $message->id]) }}" class="button button-subtle button-sm" title="Reply">↩ Reply</a>
                                            @if($message->isInbound())
                                                <form method="POST" action="{{ route('admin.communications.toggle-read', $message) }}">
                                                    @csrf
                                                    <button class="button button-subtle button-sm" type="submit">{{ $message->is_read ? 'Mark unread' : 'Mark read' }}</button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($messages->hasPages())
                <div class="card-footer">{{ $messages->links() }}</div>
            @endif
        @endif
    </section>

    @push('scripts')
    <script>
        (() => {
            const selectAll = document.getElementById('select-all-mail');
            const bar = document.getElementById('bulk-bar');
            const countEl = document.getElementById('bulk-count');
            const checks = () => Array.from(document.querySelectorAll('.mail-row-check'));

            const sync = () => {
                const selected = checks().filter((c) => c.checked).length;
                if (bar) bar.classList.toggle('is-visible', selected > 0);
                if (countEl) countEl.textContent = `${selected} selected`;
            };

            selectAll?.addEventListener('change', () => {
                checks().forEach((c) => { c.checked = selectAll.checked; });
                sync();
            });
            document.addEventListener('change', (e) => {
                if (e.target.classList?.contains('mail-row-check')) sync();
            });

            document.addEventListener('keydown', (e) => {
                if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName) || document.activeElement?.isContentEditable) return;
                if (e.key === '/') {
                    e.preventDefault();
                    document.getElementById('search')?.focus();
                } else if (e.key === 'c') {
                    window.location.href = @json(route('admin.communications.create'));
                }
            });
        })();
    </script>
    @endpush
</x-layouts.app>
