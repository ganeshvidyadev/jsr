@php
    $commAccounts = \Illuminate\Support\Facades\Schema::hasTable('mail_accounts')
        ? \App\Models\MailAccount::query()->active()->orderByDesc('is_default')->orderBy('email')->get()
        : collect();
    $sessionAccountId = session('comm_active_account_id');
    $currentAccount = $sessionAccountId ? $commAccounts->firstWhere('id', (int) $sessionAccountId) : null;
    $activeScopeId = $currentAccount?->id;

    $unreadCount = \App\Models\CommunicationMessage::query()->inbound()->notTrashed()->where('is_archived', false)->forAccount($activeScopeId)->where('is_read', false)->count();
    $starredCount = \App\Models\CommunicationMessage::query()->starred()->forAccount($activeScopeId)->count();
    $draftsCount = \App\Models\CommunicationMessage::query()->drafts()->forAccount($activeScopeId)->count();
    $trashCount = \App\Models\CommunicationMessage::query()->trashed()->forAccount($activeScopeId)->count();

    $headerAddress = $currentAccount?->email ?? ($commAccounts->firstWhere('is_default', true)?->email ?? config('mail.from.address'));
@endphp
<div class="topbar">
    <div class="topbar-title">
        <div class="muted" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <span>Communication · {{ $headerAddress }}</span>
            @if($currentAccount?->last_synced_at)
                <span style="font-size:11.5px;color:var(--text-muted);">Synced {{ $currentAccount->last_synced_at->diffForHumans() }}</span>
            @endif
        </div>
        <h1>{{ $heading }}</h1>
    </div>
    <div class="topbar-actions" style="align-items:center;">
        @if($commAccounts->isNotEmpty())
            <form method="POST" action="{{ route('admin.communications.accounts.switch') }}" class="account-switcher">
                @csrf
                <label for="mail-account-switch" class="sr-only">Switch email account</label>
                <select id="mail-account-switch" name="account_id" onchange="this.form.submit()" title="Switch active email mailbox">
                    <option value="all" @selected(! $currentAccount)>All accounts ({{ $commAccounts->count() }})</option>
                    @foreach($commAccounts as $acc)
                        <option value="{{ $acc->id }}" @selected($currentAccount?->id === $acc->id)>
                            {{ $acc->email }}@if($acc->is_default) ★@endif
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
        @if($showSync ?? false)
            <form method="POST" action="{{ route('admin.communications.sync') }}">
                @csrf
                @if($currentAccount)
                    <input type="hidden" name="account_id" value="{{ $currentAccount->id }}">
                @endif
                <button class="button button-secondary" type="submit">↻ Check for new mail</button>
            </form>
        @endif
        @unless(request()->routeIs('admin.communications.create'))
            <a class="button" href="{{ route('admin.communications.create') }}">+ Compose</a>
        @endunless
    </div>
</div>

<nav class="tabs" aria-label="Mail folders">
    <a href="{{ route('admin.communications.inbox') }}" class="tab {{ request()->routeIs('admin.communications.inbox') ? 'active' : '' }}">
        Inbox @if($unreadCount)<span class="nav-count">{{ $unreadCount }}</span>@endif
    </a>
    <a href="{{ route('admin.communications.starred') }}" class="tab {{ request()->routeIs('admin.communications.starred') ? 'active' : '' }}">
        ★ Starred @if($starredCount)<span class="nav-count nav-count-muted">{{ $starredCount }}</span>@endif
    </a>
    <a href="{{ route('admin.communications.sent') }}" class="tab {{ request()->routeIs('admin.communications.sent') ? 'active' : '' }}">Sent</a>
    <a href="{{ route('admin.communications.drafts') }}" class="tab {{ request()->routeIs('admin.communications.drafts') ? 'active' : '' }}">
        Drafts @if($draftsCount)<span class="nav-count nav-count-muted">{{ $draftsCount }}</span>@endif
    </a>
    <a href="{{ route('admin.communications.archive') }}" class="tab {{ request()->routeIs('admin.communications.archive') ? 'active' : '' }}">Archived</a>
    <a href="{{ route('admin.communications.trash') }}" class="tab {{ request()->routeIs('admin.communications.trash') ? 'active' : '' }}">
        Trash @if($trashCount)<span class="nav-count nav-count-muted">{{ $trashCount }}</span>@endif
    </a>
    <a href="{{ route('admin.communications.create') }}" class="tab {{ request()->routeIs('admin.communications.create') ? 'active' : '' }}">Compose</a>
    <a href="{{ route('admin.communications.templates.index') }}" class="tab {{ request()->routeIs('admin.communications.templates.*') ? 'active' : '' }}">Templates</a>
    <a href="{{ route('admin.communications.workflows') }}" class="tab {{ request()->routeIs('admin.communications.workflows') ? 'active' : '' }}">Workflows</a>
    <a href="{{ route('admin.communications.accounts.index') }}" class="tab {{ request()->routeIs('admin.communications.accounts.*') ? 'active' : '' }}">Accounts</a>
</nav>

@if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
