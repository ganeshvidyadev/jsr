<x-layouts.app title="Airports & Helipads | JSR Aviation">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted">Marketplace Masters · Operational Landing Infrastructure</div>
            <h1>Airports & Helipads</h1>
        </div>
        <div class="topbar-actions">
            <a class="button" href="{{ route('admin.locations.create') }}">
                <span>+ Register New Location</span>
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @can('locations.manage')
        @include('admin.partials.csv-import-card', [
            'title' => 'Bulk Add / Update Helipads & Airports via CSV',
            'description' => 'Upload a CSV file to bulk create or update airports, helipads, and private landing sites (matched by code or name + city).',
            'importRoute' => route('admin.locations.import'),
            'sampleRoute' => route('admin.locations.import-sample'),
        ])
    @endcan

    <section class="card card-flush">
        <form method="GET" class="filters filters-inline">
            <div style="flex: 1; min-width: 240px;">
                <label for="search">Search Landing Sites</label>
                <input id="search" name="search" value="{{ request('search') }}" placeholder="Search by name, ICAO/IATA code, or city...">
            </div>
            <div>
                <label for="active">Active Status</label>
                <select id="active" name="active">
                    <option value="">All statuses</option>
                    <option value="1" @selected(request('active') === '1')>Active</option>
                    <option value="0" @selected(request('active') === '0')>Inactive</option>
                </select>
            </div>
            <button class="button" type="submit">Filter</button>
            @if(request('search') || request('active') !== null)
                <a class="button button-secondary" href="{{ route('admin.locations.index') }}">Clear</a>
            @endif
        </form>
    </section>

    <section class="card card-flush" style="margin-top: 20px;">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Site Name / Code</th>
                        <th>Type</th>
                        <th>City / State</th>
                        <th>Coordinates</th>
                        <th>Permission Status</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($locations as $location)
                    <tr>
                        <td>
                            <a href="{{ route('admin.locations.show', $location) }}" style="font-weight: 700; color: var(--brand-primary); font-size: 14px;">
                                {{ $location->name }}
                            </a>
                            @if($location->code)
                                <div class="muted" style="font-size: 11px;">Code: {{ $location->code }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge badge-neutral">
                                {{ str($location->location_type->value)->replace('-', ' ')->title() }}
                            </span>
                        </td>
                        <td>
                            <div style="font-weight: 500;">{{ $location->city }}</div>
                            <div class="muted" style="font-size: 12px;">{{ $location->state ?? $location->country }}</div>
                        </td>
                        <td>
                            @if($location->latitude && $location->longitude)
                                <div style="font-size: 12px; font-family: monospace;">
                                    {{ round((float)$location->latitude, 4) }}, {{ round((float)$location->longitude, 4) }}
                                </div>
                            @else
                                <span class="badge badge-warning" style="font-size: 10px;">Missing Coords</span>
                            @endif
                        </td>
                        <td>
                            @if($location->landing_approved)
                                <span class="badge badge-success">Approved Helipad</span>
                            @elseif($location->landing_permission_required)
                                <span class="badge badge-warning">Permission Required</span>
                            @else
                                <span class="badge badge-neutral">Standard Airport</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $location->is_active ? 'badge-success' : 'badge-neutral' }}">
                                {{ $location->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td style="text-align: right;">
                            <a class="button button-secondary button-sm" href="{{ route('admin.locations.show', $location) }}">
                                View →
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <div class="empty-state-icon">📍</div>
                                <h3>No landing locations found</h3>
                                <p>No landing sites found matching your filter criteria.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($locations->hasPages())
        <div class="card-footer">
            {{ $locations->links() }}
        </div>
        @endif
    </section>
</x-layouts.app>
