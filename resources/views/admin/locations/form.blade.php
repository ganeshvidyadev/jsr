<x-layouts.app title="{{ $location->exists ? 'Edit Location: '.$location->name : 'Add Landing Location' }}">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted"><a href="{{ route('admin.locations.index') }}" style="color: var(--text-muted);">← Airports & Helipads</a> / Form</div>
            <h1>{{ $location->exists ? 'Edit Location: '.$location->name : 'Register Landing Site' }}</h1>
        </div>
        <div class="topbar-actions">
            <a class="button button-secondary" href="{{ route('admin.locations.index') }}">Back to list</a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <p style="margin: 0; font-weight: 600;">Please correct the following:</p>
            <ul style="margin: 6px 0 0 16px; padding: 0;">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <section class="card">
        <form method="POST" action="{{ $location->exists ? route('admin.locations.update', $location) : route('admin.locations.store') }}">
            @csrf
            @if($location->exists) @method('PUT') @endif

            <h2>Location Classification & Identity</h2>
            <div class="form-grid">
                <div>
                    <label for="location_type">Location Type *</label>
                    <select id="location_type" name="location_type" required>
                        @foreach(\App\Enums\LocationType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(old('location_type', $location->location_type?->value) === $type->value)>
                                {{ str($type->value)->replace('-', ' ')->title() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="name">Landing Site Name *</label>
                    <input id="name" name="name" type="text" maxlength="255" value="{{ old('name', $location->name) }}" required placeholder="e.g. Indira Gandhi International Airport">
                </div>

                <div>
                    <label for="code">ICAO / IATA / Helipad Code</label>
                    <input id="code" name="code" type="text" maxlength="20" value="{{ old('code', $location->code) }}" placeholder="e.g. VIDP / DEL">
                </div>

                <div>
                    <label for="city">City *</label>
                    <input id="city" name="city" type="text" maxlength="100" value="{{ old('city', $location->city) }}" required>
                </div>

                <div>
                    <label for="state">State</label>
                    <input id="state" name="state" type="text" maxlength="100" value="{{ old('state', $location->state) }}">
                </div>

                <div>
                    <label for="country">Country *</label>
                    <input id="country" name="country" type="text" maxlength="100" value="{{ old('country', $location->country ?: 'India') }}" required>
                </div>

                <div>
                    <label for="operating_hours">Operating Hours</label>
                    <input id="operating_hours" name="operating_hours" type="text" maxlength="255" placeholder="e.g. 24x7 / Sunrise to Sunset (VFR)" value="{{ old('operating_hours', $location->operating_hours) }}">
                </div>

                <div>
                    <label for="landing_permission_required">Landing Permission Required</label>
                    <select id="landing_permission_required" name="landing_permission_required">
                        <option value="0" @selected(! (bool) old('landing_permission_required', $location->landing_permission_required))>No (Open airport/helipad)</option>
                        <option value="1" @selected((bool) old('landing_permission_required', $location->landing_permission_required))>Yes (Site clearance required)</option>
                    </select>
                </div>
            </div>

            <h2 style="margin-top: 32px;">Coordinates & Status</h2>
            <div class="form-grid">
                <div>
                    <label for="latitude">Latitude (Decimal Degrees)</label>
                    <input type="number" step="0.0000001" min="-90" max="90" id="latitude" name="latitude" placeholder="e.g. 28.5562" value="{{ old('latitude', $location->latitude) }}">
                </div>

                <div>
                    <label for="longitude">Longitude (Decimal Degrees)</label>
                    <input type="number" step="0.0000001" min="-180" max="180" id="longitude" name="longitude" placeholder="e.g. 77.1000" value="{{ old('longitude', $location->longitude) }}">
                </div>

                <div>
                    <label for="is_active">Active Status</label>
                    <select id="is_active" name="is_active">
                        <option value="1" @selected((bool) old('is_active', $location->is_active ?? true))>Active</option>
                        <option value="0" @selected(! (bool) old('is_active', $location->is_active ?? true))>Inactive</option>
                    </select>
                </div>

                <div class="full-width">
                    <label for="notes">Internal Operational Notes</label>
                    <textarea id="notes" name="notes" maxlength="5000" rows="3" placeholder="Helipad dimensions, surface type (concrete/grass), obstacle clearance, security contacts...">{{ old('notes', $location->notes) }}</textarea>
                </div>
            </div>

            <div style="display: flex; gap: 12px; margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--border-light);">
                <button class="button" type="submit">{{ $location->exists ? 'Update Location' : 'Save location' }}</button>
                <a class="button button-secondary" href="{{ route('admin.locations.index') }}">Cancel</a>
            </div>
        </form>
    </section>
</x-layouts.app>
