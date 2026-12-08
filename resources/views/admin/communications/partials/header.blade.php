@php $unreadCount = \App\Models\CommunicationMessage::query()->inbound()->where('is_read', false)->count(); @endphp
<div class="topbar">
    <div class="topbar-title">
        <div class="muted">Communication · {{ config('mail.from.address') }}</div>
        <h1>{{ $heading }}</h1>
    </div>
    <div class="topbar-actions">
        @if($showSync ?? false)
            <form method="POST" action="{{ route('admin.communications.sync') }}">
                @csrf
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
    <a href="{{ route('admin.communications.sent') }}" class="tab {{ request()->routeIs('admin.communications.sent') ? 'active' : '' }}">Sent</a>
    <a href="{{ route('admin.communications.create') }}" class="tab {{ request()->routeIs('admin.communications.create') ? 'active' : '' }}">Compose</a>
    <a href="{{ route('admin.communications.templates.index') }}" class="tab {{ request()->routeIs('admin.communications.templates.*') ? 'active' : '' }}">Templates</a>
    <a href="{{ route('admin.communications.workflows') }}" class="tab {{ request()->routeIs('admin.communications.workflows') ? 'active' : '' }}">Booking Workflows</a>
</nav>

@if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
