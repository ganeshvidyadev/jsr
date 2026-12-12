<x-layouts.app title="{{ $operator->exists ? 'Edit Operator: '.$operator->company_name : 'Add New Helicopter Operator' }}">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted"><a href="{{ route('admin.operators.index') }}" style="color: var(--text-muted);">← Operators</a> / Form</div>
            <h1>{{ $operator->exists ? 'Edit Operator: '.$operator->company_name : 'Register Helicopter Operator' }}</h1>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <p style="margin: 0; font-weight: 600;">Please resolve the form errors:</p>
            <ul style="margin: 6px 0 0 16px; padding: 0;">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <section class="card">
        <form method="POST" action="{{ $operator->exists ? route('admin.operators.update', $operator) : route('admin.operators.store') }}">
            @csrf
            @if($operator->exists) @method('PUT') @endif

            <h2>Basic Company & Contact Information</h2>
            <div class="form-grid">
                @foreach([
                    'company_name' => 'Company Name *',
                    'legal_name' => 'Legal Registered Name',
                    'contact_person' => 'Primary Contact Person *',
                    'phone' => 'Contact Phone *',
                    'whatsapp' => 'WhatsApp Number',
                    'email' => 'Official Email *',
                    'website' => 'Website URL',
                    'city' => 'Operating City',
                    'state' => 'State',
                    'country' => 'Country *',
                    'gst_number' => 'GST Registration Number',
                    'base_location' => 'Primary Base Location (e.g. Delhi NCR, Mumbai)',
                    'emergency_contact' => '24/7 Operations / Emergency Desk'
                ] as $name => $label)
                <div>
                    <label for="{{ $name }}">{{ $label }}</label>
                    <input id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $operator->$name ?? ($name === 'country' ? 'India' : '')) }}" @required(in_array($name, ['company_name', 'contact_person', 'phone', 'email', 'country']))>
                </div>
                @endforeach

                <div class="full-width">
                    <label for="operating_regions_text">Operating Regions / States (one per line)</label>
                    <textarea id="operating_regions_text" name="operating_regions_text" rows="3" placeholder="Delhi&#10;Haryana&#10;Rajasthan&#10;Uttarakhand">{{ old('operating_regions_text', implode("\n", $operator->operating_regions ?? [])) }}</textarea>
                </div>
            </div>

            <h2 style="margin-top: 32px;">Aviation Approvals &amp; Compliance</h2>
            <div class="form-grid">
                @foreach([
                    'aviation_approval_details' => 'Aviation Approvals / DGCA NSOP Permit Reference',
                    'insurance_information' => 'Hull & Third-Party Liability Insurance Details',
                    'notes' => 'Internal Operations Notes'
                ] as $name => $label)
                <div class="full-width">
                    <label for="{{ $name }}">{{ $label }}</label>
                    <textarea id="{{ $name }}" name="{{ $name }}" rows="3">{{ old($name, $operator->$name) }}</textarea>
                </div>
                @endforeach
            </div>

            <h2 style="margin-top: 32px;">Commercial Terms &amp; Cancellation Policy</h2>
            @include('admin.operators.partials.commercial-terms-fields', [
                'operator' => $operator,
                'builderId' => 'operator-form-slabs',
            ])

            <div style="display: flex; gap: 12px; margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--border-light);">
                <button class="button" type="submit">{{ $operator->exists ? 'Update Operator Profile' : 'Save Operator Profile' }}</button>
                <a class="button button-secondary" href="{{ route('admin.operators.index') }}">Cancel</a>
            </div>
        </form>
    </section>
</x-layouts.app>
