<x-layouts.app title="{{ $location->name }}">
    <div class="topbar"><div><span class="muted">{{ $location->code }}</span><h1>{{ $location->name }}</h1></div><a class="button" href="{{ route('admin.locations.edit', $location) }}">Edit location</a></div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    <section class="card"><h2>Location details</h2><dl class="detail-grid">
        <div><dt class="muted">Type</dt><dd>{{ str($location->location_type->value)->replace('-', ' ')->title() }}</dd></div>
        <div><dt class="muted">City / state / country</dt><dd>{{ $location->city }} / {{ $location->state ?: 'Not provided' }} / {{ $location->country }}</dd></div>
        <div><dt class="muted">Coordinates</dt><dd>{{ $location->latitude ?? 'Not provided' }}, {{ $location->longitude ?? 'Not provided' }}</dd></div>
        <div><dt class="muted">Operating hours</dt><dd>{{ $location->operating_hours ?: 'Not provided' }}</dd></div>
        <div><dt class="muted">Landing permission required</dt><dd>{{ $location->landing_permission_required ? 'Yes' : 'No' }}</dd></div>
        <div><dt class="muted">Status</dt><dd>{{ $location->is_active ? 'Active' : 'Inactive' }}</dd></div>
        </dl><h3>Operational notes</h3><p class="preserve-lines">{{ $location->notes ?: 'No notes recorded.' }}</p>
    </section>
    <section class="card"><h2>Archive location</h2><p class="muted">Remove this location from active lists while retaining existing route references.</p><form method="POST" action="{{ route('admin.locations.destroy', $location) }}">@csrf @method('DELETE')<button class="button">Archive location</button></form></section>
</x-layouts.app>
