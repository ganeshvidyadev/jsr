<x-layouts.app title="{{ $customer->exists ? 'Edit customer' : 'Add customer' }}">
    <div class="topbar"><h1>{{ $customer->exists ? 'Edit customer' : 'Add customer' }}</h1><a href="{{ route('admin.customers.index') }}">Back to list</a></div>
    <section class="card">
        @if($errors->any())<div role="alert"><p>Please correct the following:</p><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ $customer->exists ? route('admin.customers.update', $customer) : route('admin.customers.store') }}">
            @csrf @if($customer->exists) @method('PUT') @endif
            <div class="form-grid">
                <div><label for="customer_type">Type</label><select id="customer_type" name="customer_type" required>@foreach(\App\Enums\CustomerType::cases() as $type)<option value="{{ $type->value }}" @selected(old('customer_type', $customer->customer_type?->value) === $type->value)>{{ str($type->value)->replace('-', ' ')->title() }}</option>@endforeach</select></div>
                <div><label for="title">Title</label><input id="title" name="title" type="text" maxlength="20" value="{{ old('title', $customer->title) }}" ></div>
                <div><label for="first_name">First name *</label><input id="first_name" name="first_name" type="text" maxlength="150" value="{{ old('first_name', $customer->first_name) }}" required></div>
                <div><label for="last_name">Last name</label><input id="last_name" name="last_name" type="text" maxlength="150" value="{{ old('last_name', $customer->last_name) }}" ></div>
                <div><label for="company">Company</label><input id="company" name="company" type="text" maxlength="255" value="{{ old('company', $customer->company) }}" ></div>
                <div><label for="email">Email</label><input id="email" name="email" type="email" maxlength="255" value="{{ old('email', $customer->email) }}" ></div>
                <div><label for="phone">Phone *</label><input id="phone" name="phone" type="tel" maxlength="30" value="{{ old('phone', $customer->phone) }}" required></div>
                <div><label for="whatsapp">WhatsApp</label><input id="whatsapp" name="whatsapp" type="tel" maxlength="30" value="{{ old('whatsapp', $customer->whatsapp) }}" ></div>
                <div><label for="city">City</label><input id="city" name="city" type="text" maxlength="100" value="{{ old('city', $customer->city) }}" ></div>
                <div><label for="state">State</label><input id="state" name="state" type="text" maxlength="100" value="{{ old('state', $customer->state) }}" ></div>
                <div><label for="country">Country *</label><input id="country" name="country" type="text" maxlength="100" value="{{ old('country', $customer->country) }}" required></div>
                <div><label for="gst_number">GST number</label><input id="gst_number" name="gst_number" type="text" maxlength="30" value="{{ old('gst_number', $customer->gst_number) }}" ></div>
                <div><label for="lead_source">Lead source</label><input id="lead_source" name="lead_source" type="text" maxlength="255" value="{{ old('lead_source', $customer->lead_source) }}" ></div>
                <div><label for="assigned_sales_user_id">Assigned staff member</label><select id="assigned_sales_user_id" name="assigned_sales_user_id"><option value="">Unassigned</option>@foreach($salesUsers as $salesUser)<option value="{{ $salesUser->id }}" @selected((string) old('assigned_sales_user_id', $customer->assigned_sales_user_id) === (string) $salesUser->id)>{{ $salesUser->name }}</option>@endforeach</select></div>
                <div class="full-width"><label for="address">Address</label><textarea id="address" name="address" maxlength="2000">{{ old('address', $customer->address) }}</textarea></div>
                <div class="full-width"><label for="notes">Internal notes</label><textarea id="notes" name="notes" maxlength="5000">{{ old('notes', $customer->notes) }}</textarea></div>
            </div><button class="button">Save customer</button>
        </form>
    </section>
</x-layouts.app>
