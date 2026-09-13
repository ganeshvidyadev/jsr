<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ConfirmFlightRequest extends FormRequest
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
            'reporting_at' => ['required', 'date', 'after:now', 'before:'.$this->route('assignment')->quotation->departure_at->toDateTimeString()],
            'pickup_address' => ['required', 'string', 'max:1000'],
            'dropoff_address' => ['required', 'string', 'max:1000'],
            'pickup_latitude' => ['required', 'numeric', 'between:-90,90'],
            'pickup_longitude' => ['required', 'numeric', 'between:-180,180'],
            'dropoff_latitude' => ['required', 'numeric', 'between:-90,90'],
            'dropoff_longitude' => ['required', 'numeric', 'between:-180,180'],
            'pickup_contact' => ['required', 'string', 'max:255'],
            'pickup_phone' => ['required', 'string', 'max:30'],
            'dropoff_contact' => ['required', 'string', 'max:255'],
            'dropoff_phone' => ['required', 'string', 'max:30'],
            'identification' => ['required', 'string', 'max:2000'],
            'security' => ['required', 'string', 'max:2000'],
            'baggage_rules' => ['required', 'string', 'max:2000'],
            'ground_transfer' => ['required', 'string', 'max:2000'],
            'exit_instructions' => ['required', 'string', 'max:2000'],
            'permissions_approved' => ['sometimes', 'boolean'],
            'permission_notes' => ['nullable', 'required_if:permissions_approved,1', 'string', 'max:5000'],
        ];
    }
}
