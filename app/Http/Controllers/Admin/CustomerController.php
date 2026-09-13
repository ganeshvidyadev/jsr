<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CustomerType;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use App\Models\User;
use App\Services\CustomerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Customer::class);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:255'], 'type' => ['nullable', 'string', 'max:30']]);
        $customers = Customer::query()->with('assignedSalesUser')
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    foreach (['first_name', 'last_name', 'company', 'email', 'phone', 'customer_number'] as $column) {
                        $query->orWhere($column, 'like', "%{$search}%");
                    }
                });
            })
            ->when($filters['type'] ?? null, fn (Builder $query, string $type): Builder => $query->where('customer_type', $type))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function create(): View
    {
        $this->authorize('create', Customer::class);

        return $this->form(new Customer(['country' => 'India', 'customer_type' => CustomerType::Individual]));
    }

    public function store(StoreCustomerRequest $request, CustomerService $service): RedirectResponse
    {
        $customer = $service->create($request->validated());

        return redirect()->route('admin.customers.show', $customer)->with('status', 'Customer created.');
    }

    public function show(Request $request, Customer $customer): View
    {
        $this->authorize('view', $customer);
        $customer->load('assignedSalesUser');

        return view('admin.customers.show', [
            'customer' => $customer,
            'enquiries' => $request->user()->can(Permission::ManageCharterRequests->value)
                ? $customer->charterRequests()->latest()->paginate(10, ['*'], 'enquiries_page') : null,
            'quotations' => $request->user()->can(Permission::ManageCustomerQuotes->value)
                ? $customer->customerQuotes()->latest('customer_quotes.created_at')->paginate(10, ['customer_quotes.*'], 'quotations_page') : null,
            'bookings' => $request->user()->can(Permission::ManageBookings->value)
                ? $customer->bookings()->latest()->paginate(10, ['*'], 'bookings_page') : null,
            'payments' => $request->user()->can(Permission::ManagePayments->value)
                ? $customer->payments()->latest('payments.created_at')->paginate(10, ['payments.*'], 'payments_page') : null,
        ]);
    }

    public function edit(Customer $customer): View
    {
        $this->authorize('update', $customer);

        return $this->form($customer);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer, CustomerService $service): RedirectResponse
    {
        $service->update($customer, $request->validated());

        return redirect()->route('admin.customers.show', $customer)->with('status', 'Customer updated.');
    }

    public function destroy(Customer $customer, CustomerService $service): RedirectResponse
    {
        $this->authorize('delete', $customer);
        $service->archive($customer);

        return redirect()->route('admin.customers.index')->with('status', 'Customer archived.');
    }

    private function form(Customer $customer): View
    {
        $salesUsers = User::query()->orderBy('name')->get(['id', 'name'])
            ->filter(fn (User $user): bool => $user->can(Permission::ManageCustomers->value));

        return view('admin.customers.form', compact('customer', 'salesUsers'));
    }
}
