<x-layouts.app title="Quotation Workflow Settings | JSR Aviation">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted">System Configuration · Quotation Engine & Commercial Rules</div>
            <h1>Quotation workflow settings</h1>
        </div>
        <div class="topbar-actions">
            <a class="button button-secondary" href="{{ route('admin.flights.index') }}">
                ← Flight Requests Pipeline
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach($errors->all() as $error)<p style="margin: 0;">{{ $error }}</p>@endforeach
        </div>
    @endif

    <!-- Company Information, Legal Policies & Base Fees -->
    <section class="card">
        <h2>Company, policies and estimated charges</h2>
        <p class="muted">All monetary amounts are in INR. Non-airport landing permissions remain subject to actual physical site inspection and authority clearance. Tax basis points: 1800 = 18% GST.</p>

        <form method="POST" action="{{ route('admin.flights.settings') }}" style="margin-top: 20px;">
            @csrf
            <h3 style="font-size: 14px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-bottom: 14px;">
                Legal Entity & Policy Documentation Links
            </h3>
            <div class="form-grid">
                @foreach([
                    'company_name' => 'Brokerage Company Name',
                    'company_address' => 'Registered Office Address',
                    'gst_number' => 'GST Registration Number (Optional)',
                    'contact_email' => 'Operations Desk Email',
                    'contact_phone' => 'Customer Care Helpline Phone',
                    'privacy_url' => 'Privacy Policy URL',
                    'terms_url' => 'Charter Terms & Conditions URL',
                    'cancellation_url' => 'Cancellation & Refund Policy URL',
                    'weather_url' => 'Weather & Operational Disruption Policy URL',
                    'permission_url' => 'Landing Site & Permission Policy URL',
                    'permission_per_site' => 'Estimated Site Permission Cost per Non-Airport (Leave blank if unknown)',
                    'tax_basis_points' => 'Tax Rate in Basis Points (e.g. 1800 for 18% GST)'
                ] as $key => $label)
                <div>
                    <label for="{{ $key }}">{{ $label }}</label>
                    <input id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $settings[$key] ?? ($key === 'tax_basis_points' ? '0' : '')) }}" @required(!in_array($key, ['gst_number', 'permission_per_site']))>
                </div>
                @endforeach
            </div>

            <h3 style="font-size: 14px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin: 28px 0 14px;">
                Default Component Fee Schedule (INR)
            </h3>
            <div class="form-grid">
                @foreach(['landing', 'airport_handling', 'ground_handling', 'crew', 'waiting', 'brokerage', 'other'] as $code)
                <div>
                    <label for="charge-{{ $code }}">{{ \App\Services\FlightEstimateService::CHARGES[$code] }}</label>
                    <input id="charge-{{ $code }}" type="number" min="0" step="0.01" name="charges[{{ $code }}]" required value="{{ old('charges.'.$code, $settings['charge_'.$code] ?? '0.00') }}">
                </div>
                @endforeach
            </div>

            <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid var(--border-light);">
                <button class="button" type="submit">Save quotation settings</button>
            </div>
        </form>
    </section>

    <!-- Aviation Services Configuration -->
    <section class="card">
        <h2>Aviation services</h2>
        <p class="muted">Active charter services linked to verified aircraft appear in public estimation tools.</p>

        <div style="display: grid; gap: 10px; margin-top: 16px;">
            @foreach($services as $service)
            <details>
                <summary>
                    <span style="font-weight: 600;">{{ $service->name }}</span> · 
                    <span class="badge {{ $service->is_active ? 'badge-success' : 'badge-neutral' }}">{{ $service->is_active ? 'Active' : 'Inactive' }}</span>
                </summary>
                <form method="POST" action="{{ route('admin.flights.service') }}" style="margin-top: 14px;">
                    @csrf
                    <input type="hidden" name="service_id" value="{{ $service->id }}">
                    <div class="form-grid">
                        <div>
                            <label>Service Name *</label>
                            <input name="name" required value="{{ $service->name }}">
                        </div>
                        <div>
                            <label>Active Status</label>
                            <select name="is_active">
                                <option value="1" @selected($service->is_active)>Active</option>
                                <option value="0" @selected(!$service->is_active)>Inactive</option>
                            </select>
                        </div>
                        <div class="full-width">
                            <label>Service Description</label>
                            <textarea name="description" rows="2">{{ $service->description }}</textarea>
                        </div>
                    </div>
                    <button class="button button-sm" style="margin-top: 8px;">Save service</button>
                </form>
            </details>
            @endforeach

            <details>
                <summary style="color: var(--brand-primary);">+ Add New Aviation Service</summary>
                <form method="POST" action="{{ route('admin.flights.service') }}" style="margin-top: 14px;">
                    @csrf
                    <div class="form-grid">
                        <div class="full-width">
                            <label>Service Name *</label>
                            <input name="name" required placeholder="e.g. Chardham Pilgrimage Tour">
                        </div>
                        <div class="full-width">
                            <label>Description</label>
                            <textarea name="description" rows="2" placeholder="Describe the mission profile and typical passenger requirements..."></textarea>
                        </div>
                    </div>
                    <input type="hidden" name="is_active" value="1">
                    <button class="button button-sm" style="margin-top: 8px;">Add service</button>
                </form>
            </details>
        </div>
    </section>

    <!-- Helicopter Types: seat and range capacity used for automatic selection -->
    <section class="card">
        <h2>Helicopter types</h2>
        <p class="muted">Customers are offered only the types whose seats and flying range fit their journey. The smallest type that fits is suggested first.</p>
        <div class="table-scroll" style="margin-top: 16px;">
            <table>
                <thead>
                    <tr><th>Type</th><th>Fleet</th><th>Seats</th><th>Max range (km)</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($aircraftTypes as $type)
                        <tr>
                            <td><strong>{{ $type->name }}</strong></td>
                            <td>{{ $type->aircraft_count }}</td>
                            <td><input form="type-{{ $type->id }}" name="seat_capacity" type="number" min="1" max="100" required value="{{ $type->seat_capacity }}" style="max-width: 90px;" aria-label="{{ $type->name }} seats"></td>
                            <td><input form="type-{{ $type->id }}" name="max_range_km" type="number" min="1" max="10000" required value="{{ $type->max_range_km }}" style="max-width: 120px;" aria-label="{{ $type->name }} range"></td>
                            <td>
                                <select form="type-{{ $type->id }}" name="is_active" aria-label="{{ $type->name }} status">
                                    <option value="1" @selected($type->is_active)>Active</option>
                                    <option value="0" @selected(! $type->is_active)>Inactive</option>
                                </select>
                            </td>
                            <td>
                                <form id="type-{{ $type->id }}" method="POST" action="{{ route('admin.flights.aircraft-type', $type) }}">
                                    @csrf
                                    <button class="button button-sm" type="submit">Save</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">No helicopter types yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Aircraft Commercial Rates & Mission Suitability -->
    <section class="card">
        <h2>Aircraft rates and service suitability</h2>
        <p class="muted">Set the hourly pricing and performance parameters for automated air-distance calculations. <a href="{{ route('admin.aircraft.index') }}">Manage fleet master data</a></p>

        <div style="display: grid; gap: 10px; margin-top: 16px;">
            @foreach($aircraft as $helicopter)
            <details>
                <summary>
                    <span style="font-weight: 700; color: var(--brand-primary);">{{ $helicopter->registration_number }}</span> · 
                    {{ $helicopter->type->name }} · 
                    <span style="font-weight: 500;">INR {{ number_format((float) $helicopter->hourly_price, 2) }} / hr</span> · 
                    <span class="muted">{{ $helicopter->operator->company_name ?? 'Operator' }}</span>
                </summary>

                <form method="POST" action="{{ route('admin.flights.aircraft', $helicopter) }}" style="margin-top: 16px;">
                    @csrf
                    <div class="form-grid">
                        @foreach([
                            'hourly_price' => 'Price per Flying Hour (INR)',
                            'minimum_hours' => 'Minimum Billable Hours',
                            'maximum_passenger_weight_kg' => 'Maximum Combined Passenger Weight (kg)',
                            'maximum_baggage_kg' => 'Maximum Baggage Allowance (kg)',
                            'cruise_speed_kmh' => 'Cruise Speed (km/h)'
                        ] as $key => $label)
                        <div>
                            <label>{{ $label }}</label>
                            <input name="{{ $key }}" type="number" step="{{ $key === 'cruise_speed_kmh' ? '1' : '0.01' }}" min="0" required value="{{ $helicopter->{$key} }}">
                        </div>
                        @endforeach

                        <div>
                            <label>Base Airport / Helipad</label>
                            <select name="base_location_id" required>
                                <option value="">Select Operational Base</option>
                                @foreach($locations as $location)
                                    <option value="{{ $location->id }}" @selected($helicopter->base_location_id === $location->id)>
                                        {{ $location->name }} ({{ $location->city }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="full-width">
                            <label>Helicopter Exterior Photo URL (HTTPS)</label>
                            <input type="url" name="image_url" placeholder="https://..." value="{{ $helicopter->images[0] ?? '' }}">
                        </div>

                        <div class="full-width">
                            <label>Eligible Aviation Services (Hold Ctrl/Cmd to select multiple)</label>
                            <select multiple name="service_ids[]" required size="5">
                                @foreach($services as $service)
                                    <option value="{{ $service->id }}" @selected($helicopter->services->contains('id', $service->id))>
                                        {{ $service->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <button class="button button-sm" style="margin-top: 12px;">Save aircraft quotation settings</button>
                </form>
            </details>
            @endforeach
        </div>
    </section>

    <!-- Location Metadata & Approved Helipads -->
    <section class="card">
        <h2>Location metadata and approved helipads</h2>
        <p class="muted">Air distance algorithms require verified coordinates. Helipads marked approved are exempt from generic non-airport permission surcharges. <a href="{{ route('admin.locations.index') }}">Manage location records</a></p>

        <div style="display: grid; gap: 10px; margin-top: 16px;">
            @foreach($locations as $location)
            <details>
                <summary>
                    <span style="font-weight: 600;">{{ $location->name }}</span>
                    @if($location->code) <span class="muted">({{ $location->code }})</span> @endif · 
                    <span class="badge {{ $location->landing_approved ? 'badge-success' : 'badge-neutral' }}">{{ $location->landing_approved ? 'Approved Helipad' : 'Standard' }}</span>
                </summary>

                <form method="POST" action="{{ route('admin.flights.location', $location) }}" style="margin-top: 14px;">
                    @csrf
                    <div class="form-grid">
                        <div>
                            <label>Google Place ID (Optional)</label>
                            <input name="place_id" value="{{ $location->place_id }}" placeholder="ChIJ...">
                        </div>
                        <div>
                            <label>Approved Helipad Verification</label>
                            <select name="landing_approved">
                                <option value="0" @selected(!$location->landing_approved)>No (Site inspection & clearance required)</option>
                                <option value="1" @selected($location->landing_approved)>Yes — Approval verified by administration</option>
                            </select>
                        </div>
                        <div class="full-width">
                            <label>Formatted Physical Address *</label>
                            <input name="formatted_address" required value="{{ $location->formatted_address ?? $location->name }}">
                        </div>
                    </div>
                    <button class="button button-sm" style="margin-top: 8px;">Save location metadata</button>
                </form>
            </details>
            @endforeach
        </div>
    </section>

    <!-- Operator Portal Accounts -->
    @can('users.manage')
    <section class="card">
        <h2>Operator portal accounts</h2>
        <p class="muted">Link an operator to an existing portal user account, or create new secure login credentials (minimum 12 characters). Share credentials over secure channels.</p>

        <div style="display: grid; gap: 10px; margin-top: 16px;">
            @foreach($operators as $operator)
            <details>
                <summary>
                    <span style="font-weight: 600;">{{ $operator->company_name }}</span> · 
                    <span class="badge {{ $operator->user_id ? 'badge-success' : 'badge-warning' }}">{{ $operator->user_id ? 'Account Linked' : 'No Portal Account' }}</span>
                </summary>

                <form method="POST" action="{{ route('admin.flights.operator-account', $operator) }}" style="margin-top: 14px;">
                    @csrf
                    <div class="form-grid">
                        <div>
                            <label>Portal Login Email *</label>
                            <input name="email" type="email" required autocomplete="off" placeholder="ops@operator.com">
                        </div>
                        <div>
                            <label>Password (for new account, min 12 characters)</label>
                            <input name="password" type="password" minlength="12" autocomplete="new-password">
                        </div>
                    </div>
                    <button class="button button-sm" style="margin-top: 8px;">Link / create operator account</button>
                </form>
            </details>
            @endforeach
        </div>
    </section>
    @endcan
</x-layouts.app>
