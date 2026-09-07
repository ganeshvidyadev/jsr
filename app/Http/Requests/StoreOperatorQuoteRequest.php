<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreOperatorQuoteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::ManageOperatorQuotes->value) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'charter_request_id' => ['required', 'integer', 'exists:charter_requests,id'], 'operator_id' => ['required', 'integer', 'exists:operators,id'], 'aircraft_id' => ['required', 'integer', 'exists:aircraft,id'], 'quote_reference' => ['nullable', 'string', 'max:100'], 'valid_until' => ['nullable', 'date', 'after:now'], 'cancellation_terms' => ['nullable', 'string', 'max:5000'], 'notes' => ['nullable', 'string', 'max:5000'], 'items' => ['required', 'array', 'min:1', 'max:30'], 'items.*.label' => ['required', 'string', 'max:150'], 'items.*.component_type' => ['required', 'string', 'max:50'], 'items.*.amount' => ['required', 'integer', 'min:0'],
        ];
    }
}
