<x-layouts.app title="{{ $location->name }} | Landing Site Details">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted"><a href="{{ route('admin.locations.index') }}" style="color: var(--text-muted);">← Airports & Helipads</a> / {{ $location->code ?: 'Location' }}</div>
            <h1>{{ $location->name }}</h1>
        </div>
        <div class="topbar-actions">
            <span class="badge {{ $location->is_active ? 'badge-success' : 'badge-neutral' }}" style="font-size: 13px; padding: 6px 14px;">
                {{ $location->is_active ? 'Active' : 'Inactive' }}
            </span>
            <a class="button button-secondary" href="{{ route('admin.locations.edit', $location) }}">
                Edit Location
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; align-items: start;">
        <div>
            <!-- Location Details Card -->
            <section class="card">
                <h2>Location details</h2>
                <dl class="detail-grid">
                    <div>
                        <dt class="muted" style="font-size: 11.5px; font-weight: 600; text-transform: uppercase;">Type</dt>
                        <dd style="font-size: 14px; font-weight: 600; margin-top: 4px;">{{ str($location->location_type->value)->replace('-', ' ')->title() }}</dd>
                    </div>

                    <div>
                        <dt class="muted" style="font-size: 11.5px; font-weight: 600; text-transform: uppercase;">City / state / country</dt>
                        <dd style="font-size: 14px; font-weight: 500; margin-top: 4px;">{{ $location->city }} / {{ $location->state ?: 'Not provided' }} / {{ $location->country }}</dd>
                    </div>

                    <div>
                        <dt class="muted" style="font-size: 11.5px; font-weight: 600; text-transform: uppercase;">Coordinates</dt>
                        <dd style="font-size: 14px; font-weight: 500; margin-top: 4px; font-family: monospace;">{{ $location->latitude ?? 'Not provided' }}, {{ $location->longitude ?? 'Not provided' }}</dd>
                    </div>

                    <div>
                        <dt class="muted" style="font-size: 11.5px; font-weight: 600; text-transform: uppercase;">Operating hours</dt>
                        <dd style="font-size: 14px; font-weight: 500; margin-top: 4px;">{{ $location->operating_hours ?: 'Not provided' }}</dd>
                    </div>

                    <div>
                        <dt class="muted" style="font-size: 11.5px; font-weight: 600; text-transform: uppercase;">Landing permission required</dt>
                        <dd style="font-size: 14px; font-weight: 500; margin-top: 4px;">{{ $location->landing_permission_required ? 'Yes' : 'No' }}</dd>
                    </div>

                    <div>
                        <dt class="muted" style="font-size: 11.5px; font-weight: 600; text-transform: uppercase;">Status</dt>
                        <dd style="font-size: 14px; font-weight: 500; margin-top: 4px;">{{ $location->is_active ? 'Active' : 'Inactive' }}</dd>
                    </div>
                </dl>

                @if($location->formatted_address)
                <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--border-light);">
                    <strong style="font-size: 12px; text-transform: uppercase; color: var(--text-muted);">Formatted Address:</strong>
                    <div style="margin-top: 4px; font-size: 13.5px;">{{ $location->formatted_address }}</div>
                </div>
                @endif

                <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--border-light);">
                    <h3 style="font-size: 13px; text-transform: uppercase; color: var(--text-muted); margin: 0 0 8px;">Operational notes</h3>
                    <p class="preserve-lines" style="background: var(--bg-muted); padding: 12px 16px; border-radius: 8px; font-size: 13.5px; margin: 0;">{{ $location->notes ?: 'No notes recorded.' }}</p>
                </div>
            </section>
        </div>

        <div>
            <!-- Archive Location Card -->
            <section class="card" style="border-left: 4px solid #ef4444;">
                <h2>Archive location</h2>
                <p class="muted" style="font-size: 13px;">Remove this location from active lists while retaining existing route references for audit history.</p>
                <form method="POST" action="{{ route('admin.locations.destroy', $location) }}" style="margin-top: 14px;">
                    @csrf
                    @method('DELETE')
                    <button class="button button-secondary" style="width: 100%; color: #991b1b; border-color: #fca5a5;" type="submit" onclick="return confirm('Are you sure you want to archive this location?')">
                        Archive location
                    </button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.app>
