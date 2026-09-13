<x-layouts.app title="Airports & helipads">
    <div class="topbar"><h1>Airports & helipads</h1><a class="button" href="{{ route('admin.locations.create') }}">Add location</a></div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    <section class="card">
        <form class="filters" method="GET">
            <div><label for="search">Search locations</label><input id="search" name="search" value="{{ request('search') }}"></div>
            <div><label for="active">Status</label><select id="active" name="active"><option value="">All statuses</option><option value="1" @selected(request('active') === '1')>Active</option><option value="0" @selected(request('active') === '0')>Inactive</option></select></div>
            <button class="button">Filter</button><a href="{{ route('admin.locations.index') }}">Clear</a>
        </form>
        <div class="table-scroll"><table><thead><tr><th>Name</th><th>Type</th><th>City</th><th>Status</th></tr></thead><tbody>
        @forelse($locations as $location)
            <tr><td><a href="{{ route('admin.locations.show', $location) }}">{{ $location->name }}</a><br><span class="muted">{{ $location->code }}</span></td><td>{{ str($location->location_type->value)->replace('-', ' ')->title() }}</td>
                <td>{{ $location->city }}</td><td>{{ $location->is_active ? 'Active' : 'Inactive' }}</td></tr>
        @empty<tr><td colspan="4">No locations found.</td></tr>@endforelse
        </tbody></table></div>{{ $locations->links() }}
    </section>
</x-layouts.app>
