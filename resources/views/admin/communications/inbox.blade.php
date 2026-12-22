<x-layouts.app title="Inbox | JSR Aviation">
    @include('admin.communications.partials.header', ['heading' => 'Inbox', 'showSync' => true])

    <section class="card card-flush">
        <form method="GET" class="filters filters-inline">
            <div>
                <label for="search">Search</label>
                <input id="search" name="search" type="search" value="{{ request('search') }}" placeholder="Sender or subject">
            </div>
            <div>
                <label for="filter">Show</label>
                <select id="filter" name="filter">
                    <option value="">All mail</option>
                    <option value="unread" @selected(request('filter') === 'unread')>Unread only</option>
                    <option value="read" @selected(request('filter') === 'read')>Read only</option>
                </select>
            </div>
            <div style="display: flex; gap: 8px;">
                <button class="button" type="submit">Apply</button>
                @if(request()->hasAny(['search', 'filter']))
                    <a href="{{ route('admin.communications.inbox') }}" class="button button-secondary">Clear</a>
                @endif
            </div>
        </form>

        @if($messages->isEmpty())
            <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <h3>No messages</h3>
                <p>New emails to {{ config('mail.from.address') }} appear here. The inbox checks for new mail every 5 minutes.</p>
            </div>
        @else
            <div class="table-scroll">
                <table class="mail-table">
                    <thead>
                        <tr><th style="width: 28px;"><span class="sr-only">Status</span></th><th>From</th><th>Subject</th><th>Received</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($messages as $message)
                            <tr class="{{ $message->is_read ? '' : 'is-unread' }}">
                                <td>@unless($message->is_read)<span class="unread-dot" title="Unread"></span>@endunless</td>
                                <td>
                                    <a href="{{ route('admin.communications.show', $message) }}" class="mail-link">{{ $message->from_name ?: $message->from_email }}</a>
                                    @if($message->from_name)<div class="muted small">{{ $message->from_email }}</div>@endif
                                </td>
                                <td>
                                    <a href="{{ route('admin.communications.show', $message) }}" class="mail-link">{{ $message->subject }}</a>
                                    <div class="muted small">{{ $message->excerpt(90) }}</div>
                                </td>
                                <td style="white-space: nowrap;">{{ $message->received_at ? $message->received_at->format('d M Y, H:i').' IST' : '—' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.communications.toggle-read', $message) }}">
                                        @csrf
                                        <button class="button button-subtle button-sm" type="submit">{{ $message->is_read ? 'Mark unread' : 'Mark read' }}</button>
                                    </form>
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
