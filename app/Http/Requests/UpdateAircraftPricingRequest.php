<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAircraftPricingRequest extends FormRequest
{
    /**
     * Shared validation rules for aircraft charter pricing and halt charges.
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
