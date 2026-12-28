<x-layouts.app title="Email Accounts | JSR Aviation">
    @include('admin.communications.partials.header', ['heading' => 'Email Accounts'])

    <section class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:18px;">
            <div>
                <h2 style="margin:0 0 4px;">Switch &amp; Manage Mailboxes</h2>
                <p class="muted small" style="margin:0;">Add addresses such as <code>info@jsraviation.co.in</code> or <code>bookings@jsraviation.co.in</code>, set the default sender, and optionally configure separate SMTP/IMAP credentials per mailbox.</p>
            </div>
            <a class="button" href="{{ route('admin.communications.accounts.create') }}">+ Add email account</a>
        </div>

        @if($accounts->isEmpty())
            <div class="empty-state" style="padding:36px 20px;">
                <div class="empty-state-icon">📬</div>
                <h3>Using default .env mailbox</h3>
                <p>Currently sending as <strong>{{ $envFromName }} &lt;{{ $envFromAddress }}&gt;</strong>@if($envImapUsername) · IMAP: <code>{{ $envImapUsername }}</code> on <code>{{ $envImapHost }}</code>@endif.</p>
                <p class="muted small">Add your email accounts (like <code>info@jsraviation.co.in</code> and <code>bookings@jsraviation.co.in</code>) to switch between them directly from the inbox and compose screen.</p>
                <a class="button" href="{{ route('admin.communications.accounts.create') }}">+ Add first email account</a>
            </div>
        @else
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Account</th>
                            <th>Sender Name</th>
                            <th>SMTP / IMAP</th>
                            <th>Messages</th>
                            <th>Last Sync</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($accounts as $account)
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                        <strong>{{ $account->email }}</strong>
                                        @if($account->is_default)
                                            <span class="badge badge-primary">Default</span>
                                        @endif
                                        @unless($account->is_active)
                                            <span class="badge badge-neutral">Disabled</span>
                                        @endunless
                                    </div>
                                    <div class="muted small">{{ $account->label }}</div>
                                </td>
                                <td>{{ $account->displayName() }}</td>
                                <td class="small">
                                    <div>SMTP: {{ $account->hasCustomSmtp() ? $account->smtp_host.':'.($account->smtp_port ?: 465) : 'Default (.env)' }}</div>
                                    <div class="muted">IMAP: {{ $account->hasOwnImap() ? $account->imap_host.':'.($account->imap_port ?: 993) : 'Default (.env)' }}</div>
                                </td>
                                <td class="small">
                                    {{ $account->total_messages_count }} total
                                    @if($account->unread_count > 0)
                                        <span class="badge badge-info" style="margin-left:4px;">{{ $account->unread_count }} unread</span>
                                    @endif
                                </td>
                                <td class="small">
                                    @if($account->last_sync_error)
                                        <span class="badge badge-danger" title="{{ $account->last_sync_error }}">Sync error</span>
                                        <div class="muted small" title="{{ $account->last_sync_error }}">{{ \Illuminate\Support\Str::limit($account->last_sync_error, 40) }}</div>
                                    @elseif($account->last_synced_at)
                                        {{ $account->last_synced_at->diffForHumans() }}
                                    @else
                                        <span class="muted">Never</span>
                                    @endif
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                        @unless($account->is_default)
                                            <form method="POST" action="{{ route('admin.communications.accounts.default', $account) }}">
                                                @csrf
                                                <button class="button button-secondary button-sm" type="submit">Set Default</button>
                                            </form>
                                        @endunless
                                        <form method="POST" action="{{ route('admin.communications.accounts.sync', $account) }}">
                                            @csrf
                                            <button class="button button-secondary button-sm" type="submit">↻ Sync</button>
                                        </form>
                                        <a class="button button-secondary button-sm" href="{{ route('admin.communications.accounts.edit', $account) }}">Edit</a>
                                        <form method="POST" action="{{ route('admin.communications.accounts.destroy', $account) }}" onsubmit="return confirm('Remove {{ $account->email }}? Messages will be kept.');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="button button-subtle button-sm" type="submit" style="color:#991b1b;">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.app>
