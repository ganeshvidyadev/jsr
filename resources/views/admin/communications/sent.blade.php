<x-layouts.app title="Sent Mail | JSR Aviation">
    @include('admin.communications.partials.header', ['heading' => 'Sent mail'])

    <section class="card card-flush">
        <form method="GET" class="filters filters-inline">
            <div>
                <label for="search">Search</label>
                <input id="search" name="search" type="search" value="{{ request('search') }}" placeholder="Recipient or subject">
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
            @if(request('batch'))
                <input type="hidden" name="batch" value="{{ request('batch') }}">
            @endif
            <div style="display: flex; gap: 8px;">
                <button class="button" type="submit">Apply</button>
                @if(request()->hasAny(['search', 'status', 'batch']))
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
                        <tr><th>To</th><th>Subject</th><th>Status</th><th>Sent by</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        @foreach($messages as $message)
                            <tr>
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
                                    @if($message->batch_id && ! request('batch'))
                                        <div><a class="muted small" href="{{ route('admin.communications.sent', ['batch' => $message->batch_id]) }}">Bulk send · view all</a></div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $message->status->badge() }}">{{ $message->status->label() }}</span>
                                    @if($message->error)<div class="muted small" title="{{ $message->error }}">{{ \Illuminate\Support\Str::limit($message->error, 50) }}</div>@endif
                                </td>
                                <td>{{ $message->sender?->name ?? '—' }}</td>
                                <td style="white-space: nowrap;">{{ ($message->sent_at ?? $message->created_at)->format('d M Y, H:i') }} IST</td>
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
