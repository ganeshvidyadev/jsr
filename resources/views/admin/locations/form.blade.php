<x-layouts.app title="{{ $location->exists ? 'Edit location' : 'Add location' }}">
    <div class="topbar"><h1>{{ $location->exists ? 'Edit location' : 'Add location' }}</h1><a href="{{ route('admin.locations.index') }}">Back to list</a></div>
    <section class="card">
        @if($errors->any())<div role="alert"><p>Please correct the following:</p><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ $location->exists ? route('admin.locations.update', $location) : route('admin.locations.store') }}">
            @csrf @if($location->exists) @method('PUT') @endif
            <div class="form-grid">
                <div><label for="location_type">Type</label><select id="location_type" name="location_type" required>@foreach(\App\Enums\LocationType::cases() as $type)<option value="{{ $type->value }}" @selected(old('location_type', $location->location_type?->value) === $type->value)>{{ str($type->value)->replace('-', ' ')->title() }}</option>@endforeach</select></div>
                <div><label for="name">Name *</label><input id="name" name="name" type="text" maxlength="255" value="{{ old('name', $location->name) }}" required></div>
                <div><label for="code">Code</label><input id="code" name="code" type="text" maxlength="20" value="{{ old('code', $location->code) }}" ></div>
                <div><label for="city">City *</label><input id="city" name="city" type="text" maxlength="100" value="{{ old('city', $location->city) }}" required></div>
                <div><label for="state">State</label><input id="state" name="state" type="text" maxlength="100" value="{{ old('state', $location->state) }}" ></div>
                <div><label for="country">Country *</label><input id="country" name="country" type="text" maxlength="100" value="{{ old('country', $location->country) }}" required></div>
                <div><label for="operating_hours">Operating hours</label><input id="operating_hours" name="operating_hours" type="text" maxlength="255" value="{{ old('operating_hours', $location->operating_hours) }}" ></div>

                <div><label for="latitude">Latitude</label><input type="number" step="0.0000001" min="-90" max="90" id="latitude" name="latitude" value="{{ old('latitude', $location->latitude) }}"></div>
                <div><label for="longitude">Longitude</label><input type="number" step="0.0000001" min="-180" max="180" id="longitude" name="longitude" value="{{ old('longitude', $location->longitude) }}"></div>
                <div><label for="is_active">Status</label><select id="is_active" name="is_active"><option value="1" @selected((bool) old('is_active', $location->is_active))>Active</option><option value="0" @selected(! (bool) old('is_active', $location->is_active))>Inactive</option></select></div>
                <div><label for="landing_permission_required">Landing permission required</label><select id="landing_permission_required" name="landing_permission_required"><option value="0" @selected(! (bool) old('landing_permission_required', $location->landing_permission_required))>No</option><option value="1" @selected((bool) old('landing_permission_required', $location->landing_permission_required))>Yes</option></select></div>
                <div class="full-width"><label for="notes">Internal notes</label><textarea id="notes" name="notes" maxlength="5000">{{ old('notes', $location->notes) }}</textarea></div>
            </div><button class="button">Save location</button>
        </form>
    </section>
</x-layouts.app>
