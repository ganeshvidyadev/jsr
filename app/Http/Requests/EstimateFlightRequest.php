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
            'aircraft_id' => ['required', 'integer', 'exists:aircraft,id'],
            'trip_type' => ['required', 'in:one-way,round-trip'],
            'pickup_id' => ['required', 'integer', 'exists:locations,id'],
            'dropoff_id' => ['required', 'integer', 'exists:locations,id'],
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
}
