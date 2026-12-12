<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAircraftPricingRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        UpdateOperatorCommercialTermsRequest::prepareCommercialInput($this);
    }

    /**
     * Shared validation rules for aircraft charter pricing, capacity limits, and booking/cancellation terms.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public static function pricingRules(): array
    {
        return [
            'hourly_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'fuel_surcharge_per_hour' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'minimum_hours' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'crew_halt_charge' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'night_halt_charge' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'pricing_notes' => ['nullable', 'string', 'max:3000'],
            'maximum_passenger_weight_kg' => ['nullable', 'numeric', 'min:1', 'max:10000'],
            'min_baggage_allowance_kg' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'maximum_baggage_kg' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'booking_terms' => ['nullable', 'string', 'max:5000'],
            'cancellation_policy' => ['nullable', 'string', 'max:5000'],
            'cancellation_slabs' => ['nullable', 'array', 'max:20'],
            'cancellation_slabs.*.window' => ['required', 'string', 'max:120'],
            'cancellation_slabs.*.penalty_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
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
        return self::pricingRules();
    }
}
