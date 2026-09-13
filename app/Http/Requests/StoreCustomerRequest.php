<?php

namespace App\Http\Requests;

use App\Enums\CustomerType;
use App\Enums\Permission;
use App\Models\Customer;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Customer::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'customer_type' => ['required', Rule::enum(CustomerType::class)],
            'title' => ['nullable', 'string', 'max:20'],
            'first_name' => ['required', 'string', 'max:150'],
            'last_name' => ['nullable', 'string', 'max:150'],
            'company' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'lead_source' => ['nullable', 'string', 'max:255'],
            'assigned_sales_user_id' => ['nullable', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                $assignee = User::query()->find($value);
                if (! $assignee?->can(Permission::ManageCustomers->value)) {
                    $fail('Choose a staff member authorized to manage customers.');
                }
            }],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
