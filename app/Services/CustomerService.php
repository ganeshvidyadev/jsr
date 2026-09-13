<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    public function __construct(private readonly ReferenceNumberService $references) {}

    /**
     * @param  array{customer_type: string, first_name: string, phone: string, country: string}  $data
     */
    public function create(array $data): Customer
    {
        return DB::transaction(fn (): Customer => Customer::query()->create([
            ...$data, 'customer_number' => $this->references->next('CUS'),
        ]));
    }

    /** @param array<string, mixed> $data */
    public function update(Customer $customer, array $data): Customer
    {
        $customer->update($data);

        return $customer->refresh();
    }

    public function archive(Customer $customer): void
    {
        $customer->delete();
    }
}
