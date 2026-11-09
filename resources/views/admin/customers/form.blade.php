<x-layouts.app title="{{ $customer->exists ? 'Edit Customer: '.$customer->first_name.' '.$customer->last_name : 'Add New Customer' }}">
    <div class="topbar">
        <div class="topbar-title">
            <div class="muted"><a href="{{ route('admin.customers.index') }}" style="color: var(--text-muted);">← Customers</a> / Form</div>
            <h1>{{ $customer->exists ? 'Edit Customer: '.$customer->first_name.' '.$customer->last_name : 'Register Customer' }}</h1>
        </div>
        <div class="topbar-actions">
            <a class="button button-secondary" href="{{ route('admin.customers.index') }}">Back to list</a>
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
        <form method="POST" action="{{ $customer->exists ? route('admin.customers.update', $customer) : route('admin.customers.store') }}">
            @csrf
            @if($customer->exists) @method('PUT') @endif

            <h2>Customer Profile & Identity</h2>
            <div class="form-grid">
                <div>
                    <label for="customer_type">Customer Type *</label>
                    <select id="customer_type" name="customer_type" required>
                        @foreach(\App\Enums\CustomerType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(old('customer_type', $customer->customer_type?->value) === $type->value)>
                                {{ str($type->value)->replace('-', ' ')->title() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="title">Title / Salutation</label>
                    <input id="title" name="title" type="text" maxlength="20" placeholder="Mr / Ms / Dr / Capt" value="{{ old('title', $customer->title) }}">
                </div>

                <div>
                    <label for="first_name">First Name *</label>
                    <input id="first_name" name="first_name" type="text" maxlength="150" required value="{{ old('first_name', $customer->first_name) }}">
                </div>

                <div>
                    <label for="last_name">Last Name</label>
                    <input id="last_name" name="last_name" type="text" maxlength="150" value="{{ old('last_name', $customer->last_name) }}">
                </div>

                <div>
                    <label for="company">Company / Organization</label>
                    <input id="company" name="company" type="text" maxlength="255" value="{{ old('company', $customer->company) }}">
                </div>

                <div>
                    <label for="gst_number">GST Number</label>
                    <input id="gst_number" name="gst_number" type="text" maxlength="30" value="{{ old('gst_number', $customer->gst_number) }}">
                </div>

                <div>
                    <label for="phone">Phone Number *</label>
                    <input id="phone" name="phone" type="tel" maxlength="30" required value="{{ old('phone', $customer->phone) }}">
                </div>

                <div>
                    <label for="whatsapp">WhatsApp Number</label>
                    <input id="whatsapp" name="whatsapp" type="tel" maxlength="30" value="{{ old('whatsapp', $customer->whatsapp) }}">
                </div>

                <div>
                    <label for="email">Email Address</label>
                    <input id="email" name="email" type="email" maxlength="255" value="{{ old('email', $customer->email) }}">
                </div>

                <div>
                    <label for="assigned_sales_user_id">Assigned Staff Member</label>
                    <select id="assigned_sales_user_id" name="assigned_sales_user_id">
                        <option value="">Unassigned</option>
                        @foreach($salesUsers as $salesUser)
                            <option value="{{ $salesUser->id }}" @selected((string) old('assigned_sales_user_id', $customer->assigned_sales_user_id) === (string) $salesUser->id)>
                                {{ $salesUser->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <h2 style="margin-top: 32px;">Location & Billing Address</h2>
            <div class="form-grid">
                <div>
                    <label for="city">City</label>
                    <input id="city" name="city" type="text" maxlength="100" value="{{ old('city', $customer->city) }}">
                </div>

                <div>
                    <label for="state">State</label>
                    <input id="state" name="state" type="text" maxlength="100" value="{{ old('state', $customer->state) }}">
                </div>

                <div>
                    <label for="country">Country *</label>
                    <input id="country" name="country" type="text" maxlength="100" required value="{{ old('country', $customer->country ?: 'India') }}">
                </div>

                <div>
                    <label for="lead_source">Lead Source</label>
                    <input id="lead_source" name="lead_source" type="text" maxlength="255" placeholder="Website / Referral / Partner" value="{{ old('lead_source', $customer->lead_source) }}">
                </div>

                <div class="full-width">
                    <label for="address">Full Billing Address</label>
                    <textarea id="address" name="address" maxlength="2000" rows="3">{{ old('address', $customer->address) }}</textarea>
                </div>

                <div class="full-width">
                    <label for="notes">Internal CRM Notes</label>
                    <textarea id="notes" name="notes" maxlength="5000" rows="3" placeholder="Travel preferences, preferred aircraft types, corporate billing arrangements...">{{ old('notes', $customer->notes) }}</textarea>
                </div>
            </div>

            <div style="display: flex; gap: 12px; margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--border-light);">
                <button class="button" type="submit">{{ $customer->exists ? 'Update Customer' : 'Save customer' }}</button>
                <a class="button button-secondary" href="{{ route('admin.customers.index') }}">Cancel</a>
            </div>
        </form>
    </section>
</x-layouts.app>
