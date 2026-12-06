<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EstimateFlightRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'aviation_service_id' => ['required', 'integer', 'exists:aviation_services,id'],
            'aircraft_type_id' => ['required', 'integer', 'exists:aircraft_types,id'],
            'trip_type' => ['required', 'in:one-way,round-trip'],
            'stops' => ['required', 'array', 'min:2', 'max:10'],
            'stops.*.location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'stops.*.name' => ['required_without:stops.*.location_id', 'nullable', 'string', 'max:255'],
            'stops.*.place_id' => ['nullable', 'string', 'max:255'],
            'stops.*.formatted_address' => ['nullable', 'string', 'max:500'],
            'stops.*.latitude' => ['required_without:stops.*.location_id', 'nullable', 'numeric', 'between:-90,90'],
            'stops.*.longitude' => ['required_without:stops.*.location_id', 'nullable', 'numeric', 'between:-180,180'],
            'stops.*.city' => ['nullable', 'string', 'max:120'],
            'stops.*.state' => ['nullable', 'string', 'max:120'],
            'stops.*.country' => ['nullable', 'string', 'max:120'],
            'departure_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'departure_time' => ['required', 'date_format:H:i'],
            'return_at' => ['nullable', 'required_if:trip_type,round-trip', 'date', 'after:departure_date'],
            'passengers' => ['required', 'integer', 'between:1,30'],
            'passenger_weight_kg' => ['required', 'numeric', 'between:1,10000'],
            'baggage_kg' => ['required', 'numeric', 'between:0,10000'],
            'customer_name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'string', 'regex:/^[0-9+() -]{8,20}$/'],
            'email' => ['required', 'email:rfc', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stops.min' => 'Add at least a departure and a destination.',
            'stops.*.latitude.required_without' => 'Choose each location from the airport/helipad list or from Google search.',
            'stops.*.name.required_without' => 'Choose each location from the airport/helipad list or from Google search.',
        ];
    }
}
