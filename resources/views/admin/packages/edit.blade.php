<x-layouts.app title="Edit Helicopter Package | JSR Aviation">
    <div style="margin-bottom: 24px;">
        <a href="{{ route('admin.packages.index') }}" class="muted" style="font-size: 13px;">&larr; Back to Packages</a>
        <h1 style="font-size: 24px; font-weight: 800; color: var(--text-primary); margin: 6px 0 0;">
            Edit Package: {{ $package->name }}
        </h1>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul style="margin: 0; padding-left: 20px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card" style="max-width: 840px;">
        <form method="POST" action="{{ route('admin.packages.update', $package) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label class="form-label" for="package_type">Package Category *</label>
                    <select name="package_type" id="package_type" class="form-control" required>
                        <option value="chardham_yatra" {{ old('package_type', $package->package_type) === 'chardham_yatra' ? 'selected' : '' }}>Char Dham Yatra by Helicopter</option>
                        <option value="wedding_entry" {{ old('package_type', $package->package_type) === 'wedding_entry' ? 'selected' : '' }}>Shadi Flower Varsha & Dulha / Dulhan Entry</option>
                        <option value="travel" {{ old('package_type', $package->package_type) === 'travel' ? 'selected' : '' }}>Executive & Leisure Travel</option>
                        <option value="election_campaign" {{ old('package_type', $package->package_type) === 'election_campaign' ? 'selected' : '' }}>Election Campaign & Political Tour</option>
                        <option value="bespoke" {{ old('package_type', $package->package_type) === 'bespoke' ? 'selected' : '' }}>Bespoke Aerial Mission</option>
                    </select>
                </div>

                <div>
                    <label class="form-label" for="pricing_model">Pricing Model *</label>
                    <select name="pricing_model" id="pricing_model" class="form-control" required>
                        <option value="fixed" {{ old('pricing_model', $package->pricing_model) === 'fixed' ? 'selected' : '' }}>Fixed Itinerary Price</option>
                        <option value="variable_flight_hours" {{ old('pricing_model', $package->pricing_model) === 'variable_flight_hours' ? 'selected' : '' }}>Variable by Flying Hours (Base → Venue → Base)</option>
                        <option value="per_hour" {{ old('pricing_model', $package->pricing_model) === 'per_hour' ? 'selected' : '' }}>Strict Per Hour Rate</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom: 16px;">
                <label class="form-label" for="name">Package Name *</label>
                <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $package->name) }}" required>
            </div>

            <div style="margin-bottom: 16px;">
                <label class="form-label" for="description">Detailed Description *</label>
                <textarea name="description" id="description" rows="3" class="form-control" required>{{ old('description', $package->description) }}</textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label class="form-label" for="hourly_price">Operator Hourly Rate (INR ₹) *</label>
                    <input type="number" step="0.01" name="hourly_price" id="hourly_price" class="form-control" value="{{ old('hourly_price', $package->hourly_price) }}" required>
                    <span class="muted" style="font-size: 11.5px;">Base vendor cost. Super Admin margin will automatically be added on the public website.</span>
                </div>

                <div>
                    <label class="form-label" for="total_flight_hours">Standard Flight Hours *</label>
                    <input type="number" step="0.1" name="total_flight_hours" id="total_flight_hours" class="form-control" value="{{ old('total_flight_hours', $package->total_flight_hours) }}" required>
                </div>
            </div>

            <div style="margin-bottom: 16px;">
                <label class="form-label" for="location_permission_note">Location Permission Note (Critical Disclaimer)</label>
                <textarea name="location_permission_note" id="location_permission_note" rows="2" class="form-control">{{ old('location_permission_note', $package->location_permission_note) }}</textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label class="form-label" for="inclusions">Charter Inclusions</label>
                    <textarea name="inclusions" id="inclusions" rows="4" class="form-control">{{ old('inclusions', $package->inclusions) }}</textarea>
                </div>

                <div>
                    <label class="form-label" for="exclusions">Charter Exclusions</label>
                    <textarea name="exclusions" id="exclusions" rows="4" class="form-control">{{ old('exclusions', $package->exclusions) }}</textarea>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px;">
                <div>
                    <label class="form-label" for="operator_id">Assigned Operator</label>
                    <select name="operator_id" id="operator_id" class="form-control">
                        <option value="">-- Any Qualified NSOP Operator --</option>
                        @foreach($operators as $op)
                            <option value="{{ $op->id }}" {{ old('operator_id', $package->operator_id) == $op->id ? 'selected' : '' }}>
                                {{ $op->company_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label" for="aircraft_id">Assigned Helicopter Model</label>
                    <select name="aircraft_id" id="aircraft_id" class="form-control">
                        <option value="">-- Standard Fleet Matching --</option>
                        @foreach($aircraft as $ac)
                            <option value="{{ $ac->id }}" {{ old('aircraft_id', $package->aircraft_id) == $ac->id ? 'selected' : '' }}>
                                {{ $ac->type?->name ?? 'Helicopter' }} ({{ $ac->registration_number }}) - ₹{{ number_format((float) $ac->hourly_price, 0) }}/hr
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            @include('admin.packages.partials.thumbnail-field', ['package' => $package])

            <div style="margin-bottom: 24px;">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $package->is_active) ? 'checked' : '' }}>
                    <span style="font-size: 13.5px; font-weight: 600; color: var(--text-primary);">Active on public website catalog</span>
                </label>
            </div>

            <div style="display: flex; gap: 12px;">
                <button type="submit" class="button">
                    Update Package
                </button>
                <a href="{{ route('admin.packages.index') }}" class="button button-secondary">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</x-layouts.app>
