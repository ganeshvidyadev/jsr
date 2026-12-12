<x-layouts.app title="{{ $aircraft->exists ? 'Edit Helicopter: '.$aircraft->registration_number : 'Register New Helicopter' }}">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted"><a href="{{ route('admin.aircraft.index') }}" style="color: var(--text-muted);">← Aircraft Fleet</a> / Form</div>
            <h1>{{ $aircraft->exists ? 'Edit Aircraft: '.$aircraft->registration_number : 'Register Helicopter' }}</h1>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <p style="margin: 0; font-weight: 600;">Please check the following form inputs:</p>
            <ul style="margin: 6px 0 0 16px; padding: 0;">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <section class="card">
        <form method="POST" action="{{ $aircraft->exists ? route('admin.aircraft.update', $aircraft) : route('admin.aircraft.store') }}">
            @csrf
            @if($aircraft->exists) @method('PUT') @endif

            <h2>Helicopter & Operator Assignment</h2>
            <div class="form-grid">
                <div>
                    <label for="operator_id">Assigned Operator *</label>
                    <select id="operator_id" name="operator_id" required>
                        <option value="">Select Operator</option>
                        @foreach($operators as $operator)
                            <option value="{{ $operator->id }}" @selected(old('operator_id', $aircraft->operator_id) == $operator->id)>
                                {{ $operator->company_name }} ({{ $operator->operator_number }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="aircraft_type_id">Aircraft / Helicopter Model *</label>
                    <select id="aircraft_type_id" name="aircraft_type_id" required>
                        <option value="">Select Aircraft Model</option>
                        @foreach($types as $type)
                            <option value="{{ $type->id }}" @selected(old('aircraft_type_id', $aircraft->aircraft_type_id) == $type->id)>
                                {{ $type->name }}@if($type->category) ({{ $type->category->name }})@endif
                            </option>
                        @endforeach
                    </select>
                </div>

                @foreach([
                    'registration_number' => 'Tail Registration (e.g. VT-AAA) *',
                    'passenger_capacity' => 'Max Capacity (Passenger Seats) *',
                    'crew_capacity' => 'Crew Capacity *',
                    'base_location' => 'Base Airport / Helipad',
                    'range_km' => 'Operational Range (km)',
                    'cruise_speed_kmh' => 'Cruise Speed (km/h)',
                    'baggage_capacity' => 'Baggage Compartment Description',
                    'year' => 'Year of Manufacture'
                ] as $name => $label)
                <div>
                    <label for="{{ $name }}">{{ $label }}</label>
                    <input id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $aircraft->$name) }}" @required(in_array($name, ['registration_number', 'passenger_capacity', 'crew_capacity']))>
                </div>
                @endforeach

                @if($aircraft->exists)
                <div>
                    <label for="status">Operational Status</label>
                    <select id="status" name="status">
                        <option value="active" @selected(old('status', $aircraft->status->value ?? $aircraft->status) === 'active')>Active</option>
                        <option value="maintenance" @selected(old('status', $aircraft->status->value ?? $aircraft->status) === 'maintenance')>Maintenance</option>
                        <option value="inactive" @selected(old('status', $aircraft->status->value ?? $aircraft->status) === 'inactive')>Inactive</option>
                    </select>
                </div>
                @endif

                <div class="full-width">
                    <label for="description">Helicopter Cabin & Specification Description</label>
                    <textarea id="description" name="description" rows="3" placeholder="Cabin configuration, luxury interior features, medical kit, or special mission equipment...">{{ old('description', $aircraft->description) }}</textarea>
                </div>
            </div>

            <h2 style="margin-top: 28px;">Commercial Pricing, Capacity &amp; Halt Charges</h2>
            @include('admin.aircraft.partials.pricing-fields', [
                'aircraft' => $aircraft,
                'prefix' => 'aircraft-form',
            ])

            <h2 style="margin-top: 28px;">Booking Terms &amp; Cancellation Policy</h2>
            @include('admin.aircraft.partials.terms-and-cancellation-fields', [
                'aircraft' => $aircraft,
                'prefix' => 'aircraft-form-terms',
                'builderId' => 'aircraft-form-slabs',
            ])

            <div style="display: flex; gap: 12px; margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--border-light);">
                <button class="button" type="submit">{{ $aircraft->exists ? 'Update Aircraft' : 'Register Aircraft' }}</button>
                <a class="button button-secondary" href="{{ route('admin.aircraft.index') }}">Cancel</a>
            </div>
        </form>
    </section>
</x-layouts.app>
