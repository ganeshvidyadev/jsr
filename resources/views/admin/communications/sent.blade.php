<x-layouts.app title="Sent Mail | JSR Aviation">
    @include('admin.communications.partials.header', ['heading' => 'Sent mail'])

    <section class="card card-flush">
        <form method="GET" class="filters filters-inline">
            <div>
                <label for="search">Search</label>
                <input id="search" name="search" type="search" value="{{ request('search') }}" placeholder="Recipient, sender, or subject">
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach([\App\Enums\MessageStatus::Queued, \App\Enums\MessageStatus::Sent, \App\Enums\MessageStatus::Failed] as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="label">Label</label>
                <select id="label" name="label">
                    <option value="">All labels</option>
                    @foreach(\App\Models\CommunicationMessage::AVAILABLE_LABELS as $labelKey => $labelName)
                        <option value="{{ $labelKey }}" @selected(request('label') === $labelKey)>{{ $labelName }}</option>
                    @endforeach
                </select>
            </div>
            @if(request('batch'))
                <input type="hidden" name="batch" value="{{ request('batch') }}">
            @endif
            <div style="display: flex; gap: 8px;">
                <button class="button" type="submit">Apply</button>
                @if(request()->hasAny(['search', 'status', 'batch', 'label']))
                    <a href="{{ route('admin.communications.sent') }}" class="button button-secondary">Clear</a>
                @endif
            </div>
        </form>

        @if(request('batch'))
            <div class="alert alert-info" style="margin: 0 20px 16px;">Showing one bulk send ({{ $messages->total() }} recipients).</div>
        @endif

        @if($messages->isEmpty())
            <div class="empty-state">
                <div class="empty-state-icon">✉️</div>
                <h3>No sent mail</h3>
                <p>Emails you send from Compose are listed here with their delivery status.</p>
                <a class="button" href="{{ route('admin.communications.create') }}">Compose email</a>
            </div>
        @else
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr><th style="width:32px;"></th><th>To</th><th>Subject</th><th>Status</th><th>From / By</th><th>Date</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($messages as $message)
                            <tr>
                                <td>
                                    <form method="POST" action="{{ route('admin.communications.toggle-star', $message) }}">
                                        @csrf
                                        <button type="submit" class="star-btn {{ $message->is_starred ? 'is-starred' : '' }}" title="{{ $message->is_starred ? 'Remove star' : 'Star message' }}">
                                            {{ $message->is_starred ? '★' : '☆' }}
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <a href="{{ route('admin.communications.show', $message) }}" class="mail-link">
                                        {{ $message->operator?->company_name ?? ($message->customer ? trim($message->customer->first_name.' '.$message->customer->last_name) : null) ?? $message->recipientList() }}
                                    </a>
                                    @if($message->operator || $message->customer)
                                        <div class="muted small">{{ $message->recipientList() }}</div>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('admin.communications.show', $message) }}" class="mail-link">{{ $message->subject }}</a>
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
                                    <div class="muted small">{{ $message->excerpt(80) }}</div>
                                    @if($message->batch_id && ! request('batch'))
                                        <div><a class="muted small" href="{{ route('admin.communications.sent', ['batch' => $message->batch_id]) }}">Bulk send · view all</a></div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $message->status->badge() }}">{{ $message->status->label() }}</span>
                                    @if($message->error)<div class="muted small" title="{{ $message->error }}">{{ \Illuminate\Support\Str::limit($message->error, 50) }}</div>@endif
                                </td>
                                <td class="small">
                                    <div>{{ $message->from_email ?: '—' }}</div>
                                    <div class="muted">{{ $message->sender?->name ?? '—' }}</div>
                                </td>
                                <td style="white-space: nowrap;">{{ ($message->sent_at ?? $message->created_at)->format('d M Y, H:i') }} IST</td>
                                <td>
                                    <div class="mail-row-actions">
                                        <a href="{{ route('admin.communications.create', ['reply_to' => $message->id]) }}" class="button button-subtle button-sm" title="Follow-up / Reply">↩ Reply</a>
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
</x-layouts.app>
