<x-layouts.app title="Customers">
    <div class="topbar"><h1>Customers</h1><a class="button" href="{{ route('admin.customers.create') }}">Add customer</a></div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    <section class="card">
        <form class="filters" method="GET">
            <div><label for="search">Search customers</label><input id="search" name="search" value="{{ request('search') }}"></div>
            <div><label for="type">Customer type</label><select id="type" name="type"><option value="">All types</option>@foreach(\App\Enums\CustomerType::cases() as $type)<option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ str($type->value)->replace('-', ' ')->title() }}</option>@endforeach</select></div>
            <button class="button">Filter</button><a href="{{ route('admin.customers.index') }}">Clear</a>
        </form>
        <div class="table-scroll"><table><thead><tr><th>Name</th><th>Type</th><th>Contact</th><th>Assigned to</th></tr></thead><tbody>
        @forelse($customers as $customer)
            <tr><td><a href="{{ route('admin.customers.show', $customer) }}">{{ $customer->first_name }} {{ $customer->last_name }}</a><br><span class="muted">{{ $customer->company }}</span></td><td>{{ str($customer->customer_type->value)->replace('-', ' ')->title() }}</td>
                <td>{{ $customer->email }}<br>{{ $customer->phone }}</td><td>{{ $customer->assignedSalesUser?->name ?? 'Unassigned' }}</td></tr>
        @empty<tr><td colspan="4">No customers found.</td></tr>@endforelse
        </tbody></table></div>{{ $customers->links() }}
    </section>
</x-layouts.app>
