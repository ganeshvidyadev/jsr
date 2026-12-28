<x-layouts.app title="Drafts | JSR Aviation">
    @include('admin.communications.partials.header', ['heading' => 'Drafts'])

    <section class="card card-flush">
        <form method="GET" class="filters filters-inline">
            <div>
                <label for="search">Search</label>
                <input id="search" name="search" type="search" value="{{ request('search') }}" placeholder="Recipient or subject">
            </div>
            <div style="display:flex;gap:8px;">
                <button class="button" type="submit">Apply</button>
                @if(request('search'))
                    <a href="{{ route('admin.communications.drafts') }}" class="button button-secondary">Clear</a>
                @endif
            </div>
        </form>

        @if($messages->isEmpty())
            <div class="empty-state">
                <div class="empty-state-icon">📝</div>
                <h3>No saved drafts</h3>
                <p>Click "Save draft" while composing to continue an email later.</p>
                <a class="button" href="{{ route('admin.communications.create') }}">Compose email</a>
            </div>
        @else
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr><th>To</th><th>Subject</th><th>Account</th><th>Updated</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($messages as $draft)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.communications.create', ['draft' => $draft->id]) }}" class="mail-link">
                                        {{ $draft->draft_recipient_input ?: ($draft->recipientList() ?: '(no recipient)') }}
                                    </a>
                                </td>
                                <td>
                                    <a href="{{ route('admin.communications.create', ['draft' => $draft->id]) }}" class="mail-link">
                                        <span class="badge badge-neutral" style="margin-right:6px;">Draft</span>
                                        {{ $draft->subject ?: '(no subject)' }}
                                    </a>
                                    @if($draft->attachments->isNotEmpty())
                                        <span title="{{ $draft->attachments->count() }} attachment(s)">📎</span>
                                    @endif
                                    <div class="muted small">{{ $draft->excerpt(85) }}</div>
                                </td>
                                <td class="small muted">{{ $draft->from_email ?: '—' }}</td>
                                <td style="white-space:nowrap;">{{ $draft->updated_at->format('d M Y, H:i') }} IST</td>
                                <td>
                                    <div class="mail-row-actions">
                                        <a href="{{ route('admin.communications.create', ['draft' => $draft->id]) }}" class="button button-secondary button-sm">Edit</a>
                                        <form method="POST" action="{{ route('admin.communications.trash.move', $draft) }}">
                                            @csrf
                                            <button type="submit" class="button button-subtle button-sm" style="color:#991b1b;">Discard</button>
                                        </form>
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
