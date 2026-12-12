<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAircraftRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        UpdateOperatorCommercialTermsRequest::prepareCommercialInput($this);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('aircraft')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'operator_id' => ['required', 'integer', 'exists:operators,id'],
            'aircraft_type_id' => ['required', 'integer', 'exists:aircraft_types,id'],
            'registration_number' => ['required', 'string', 'max:30', Rule::unique('aircraft', 'registration_number')->ignore($this->route('aircraft'))],
            'passenger_capacity' => ['required', 'integer', 'min:1', 'max:30'],
            'crew_capacity' => ['required', 'integer', 'min:1', 'max:10'],
            'base_location' => ['nullable', 'string', 'max:150'],
            'range_km' => ['nullable', 'integer', 'min:1'],
            'cruise_speed_kmh' => ['nullable', 'integer', 'min:1'],
            'baggage_capacity' => ['nullable', 'string', 'max:150'],
            'year' => ['nullable', 'integer', 'min:1950', 'max:'.(now()->year + 1)],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['active', 'maintenance', 'inactive'])],
            ...UpdateAircraftPricingRequest::pricingRules(),
        ];
    }
}
