<x-layouts.app title="Create Helicopter Package | JSR Aviation">
    <div style="margin-bottom: 24px;">
        <a href="{{ route('admin.packages.index') }}" class="muted" style="font-size: 13px;">&larr; Back to Packages</a>
        <h1 style="font-size: 24px; font-weight: 800; color: var(--text-primary); margin: 6px 0 0;">
            Create Helicopter Package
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
        <form method="POST" action="{{ route('admin.packages.store') }}" enctype="multipart/form-data">
            @csrf

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label class="form-label" for="package_type">Package Category *</label>
                    <select name="package_type" id="package_type" class="form-control" required onchange="applyTemplate(this.value)">
                        <option value="chardham_yatra">Char Dham Yatra by Helicopter</option>
                        <option value="wedding_entry">Shadi Flower Varsha & Dulha / Dulhan Entry</option>
                        <option value="travel">Executive & Leisure Travel</option>
                        <option value="election_campaign">Election Campaign & Political Tour</option>
                        <option value="bespoke">Bespoke Aerial Mission</option>
                    </select>
                </div>

                <div>
                    <label class="form-label" for="pricing_model">Pricing Model *</label>
                    <select name="pricing_model" id="pricing_model" class="form-control" required>
                        <option value="fixed">Fixed Itinerary Price</option>
                        <option value="variable_flight_hours">Variable by Flying Hours (Base → Venue → Base)</option>
                        <option value="per_hour">Strict Per Hour Rate</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom: 16px;">
                <label class="form-label" for="name">Package Name *</label>
                <input type="text" name="name" id="name" class="form-control" value="{{ old('name', 'Char Dham Yatra by VIP Helicopter') }}" required>
            </div>

            <div style="margin-bottom: 16px;">
                <label class="form-label" for="description">Detailed Description *</label>
                <textarea name="description" id="description" rows="3" class="form-control" required>{{ old('description', 'Complete sacred pilgrimage to Yamunotri, Gangotri, Kedarnath, and Badrinath by VIP helicopter charter. VIP priority darshan and dedicated shuttle coordination included.') }}</textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label class="form-label" for="hourly_price">Operator Hourly Rate (INR ₹) *</label>
                    <input type="number" step="0.01" name="hourly_price" id="hourly_price" class="form-control" value="{{ old('hourly_price', 115000) }}" required>
                    <span class="muted" style="font-size: 11.5px;">Base vendor cost. Super Admin margin will automatically be added on the public website.</span>
                </div>

                <div>
                    <label class="form-label" for="total_flight_hours">Standard Flight Hours *</label>
                    <input type="number" step="0.1" name="total_flight_hours" id="total_flight_hours" class="form-control" value="{{ old('total_flight_hours', 12.0) }}" required>
                    <span class="muted" style="font-size: 11.5px;">For wedding entry, total hours depend on ferry from base to venue and return.</span>
                </div>
            </div>

            <div style="margin-bottom: 16px;">
                <label class="form-label" for="location_permission_note">Location Permission Note (Critical Disclaimer)</label>
                <textarea name="location_permission_note" id="location_permission_note" rows="2" class="form-control">{{ old('location_permission_note', 'Shrine Board helipad landing slots and valley flight approvals included in package coordination.') }}</textarea>
                <span class="muted" style="font-size: 11.5px;">For Shadi Varsha: "Location permission expenses (DM/SDM clearance, Fire NOC, Police NOC, and temporary helipad construction) are excluded from the total price."</span>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label class="form-label" for="inclusions">Charter Inclusions (One per line)</label>
                    <textarea name="inclusions" id="inclusions" rows="4" class="form-control">{{ old('inclusions', "• Complete helicopter charter\n• VIP darshan priority\n• Ground logistics coordination\n• 24x7 Flight ops monitoring") }}</textarea>
                </div>

                <div>
                    <label class="form-label" for="exclusions">Charter Exclusions (One per line)</label>
                    <textarea name="exclusions" id="exclusions" rows="4" class="form-control">{{ old('exclusions', "• Personal offerings and temple donations\n• Weather-related unscheduled night halts") }}</textarea>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px;">
                <div>
                    <label class="form-label" for="operator_id">Assigned Operator / Vendor</label>
                    <select name="operator_id" id="operator_id" class="form-control">
                        <option value="">-- Any Qualified NSOP Operator --</option>
                        @foreach($operators as $op)
                            <option value="{{ $op->id }}" {{ old('operator_id') == $op->id ? 'selected' : '' }}>
                                {{ $op->company_name }} ({{ $op->nsop_permit_number ?? 'NSOP' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label" for="aircraft_id">Assigned Helicopter Model</label>
                    <select name="aircraft_id" id="aircraft_id" class="form-control">
                        <option value="">-- Standard Fleet Matching --</option>
                        @foreach($aircraft as $ac)
                            <option value="{{ $ac->id }}" {{ old('aircraft_id') == $ac->id ? 'selected' : '' }}>
                                {{ $ac->type?->name ?? 'Helicopter' }} ({{ $ac->registration_number }}) - ₹{{ number_format((float) $ac->hourly_price, 0) }}/hr
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            @include('admin.packages.partials.thumbnail-field', ['package' => null])

            <div style="margin-bottom: 24px;">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                    <span style="font-size: 13.5px; font-weight: 600; color: var(--text-primary);">Publish on public website package catalog immediately</span>
                </label>
            </div>

            <div style="display: flex; gap: 12px;">
                <button type="submit" class="button">
                    Save Helicopter Package
                </button>
                <a href="{{ route('admin.packages.index') }}" class="button button-secondary">
                    Cancel
                </a>
            </div>
        </form>
    </div>

    <script>
        function applyTemplate(type) {
            if (type === 'wedding_entry') {
                document.getElementById('name').value = 'Shadi Flower Varsha & Dulha / Dulhan Royal Entry';
                document.getElementById('pricing_model').value = 'variable_flight_hours';
                document.getElementById('total_flight_hours').value = '2.0';
                document.getElementById('hourly_price').value = '95000';
                document.getElementById('location_permission_note').value = 'NOTE: Location permission expenses (DM/SDM clearance, Fire NOC, Police NOC, and temporary helipad construction) are excluded from the total price.';
                document.getElementById('inclusions').value = "• Aircraft ferry from nearest base helipad to venue and return\n• Low-level aerial rose petal shower (up to 100 kg)\n• Royal couple entry / bidaai flyout\n• Pilot flight coordination";
                document.getElementById('exclusions').value = "• Location permission expenses (DM/Police/Fire NOC and ground barricading) are EXCLUDED and client responsibility";
            } else if (type === 'chardham_yatra') {
                document.getElementById('name').value = 'Char Dham Yatra by VIP Helicopter';
                document.getElementById('pricing_model').value = 'fixed';
                document.getElementById('total_flight_hours').value = '12.0';
                document.getElementById('hourly_price').value = '115000';
                document.getElementById('location_permission_note').value = 'Shrine Board helipad landing slots and valley flight approvals included in package coordination.';
            } else if (type === 'election_campaign') {
                document.getElementById('name').value = 'Election Campaign & Political Tour Flying';
                document.getElementById('pricing_model').value = 'per_hour';
                document.getElementById('total_flight_hours').value = '4.0';
                document.getElementById('hourly_price').value = '110000';
                document.getElementById('location_permission_note').value = 'District Election Officer (DEO) and local police permissions required for every rally ground landing.';
            } else if (type === 'travel') {
                document.getElementById('name').value = 'Executive & Leisure Travel Helicopter Charter';
                document.getElementById('pricing_model').value = 'per_hour';
                document.getElementById('total_flight_hours').value = '1.5';
                document.getElementById('hourly_price').value = '90000';
                document.getElementById('location_permission_note').value = 'Non-airport private helipads require site survey and local administration approval.';
            }
        }
    </script>
</x-layouts.app>
