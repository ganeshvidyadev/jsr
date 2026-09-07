<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerQuoteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::ManageCustomerQuotes->value) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'charter_request_id' => ['required', 'integer', 'exists:charter_requests,id'], 'operator_quote_ids' => ['required', 'array', 'min:1', 'max:5'], 'operator_quote_ids.*' => ['integer', 'distinct', 'exists:operator_quotes,id'], 'brokerage_method' => ['required', Rule::in(['percentage', 'fixed'])], 'brokerage_value' => ['required', 'integer', 'min:0'], 'service_fee' => ['nullable', 'integer', 'min:0'], 'tax_basis_points' => ['nullable', 'integer', 'min:0', 'max:10000'], 'valid_until' => ['required', 'date', 'after:now'], 'inclusions' => ['nullable', 'string', 'max:5000'], 'exclusions' => ['nullable', 'string', 'max:5000'], 'payment_terms' => ['nullable', 'string', 'max:5000'], 'cancellation_terms' => ['nullable', 'string', 'max:5000'], 'customer_notes' => ['nullable', 'string', 'max:5000'], 'internal_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
