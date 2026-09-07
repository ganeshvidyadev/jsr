<?php

namespace App\Http\Requests;

use App\Enums\CharterPurpose;
use App\Enums\CustomerType;
use App\Enums\TripType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCharterRequestRequest extends FormRequest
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
            'customer.customer_type' => ['required', Rule::enum(CustomerType::class)], 'customer.first_name' => ['required', 'string', 'max:100'], 'customer.last_name' => ['nullable', 'string', 'max:100'], 'customer.company' => ['nullable', 'string', 'max:150'], 'customer.email' => ['required', 'email:rfc', 'max:255'], 'customer.phone' => ['required', 'string', 'regex:/^[0-9+() -]{8,20}$/'], 'customer.whatsapp' => ['nullable', 'string', 'regex:/^[0-9+() -]{8,20}$/'],
            'trip_type' => ['required', Rule::enum(TripType::class)], 'purpose' => ['required', Rule::enum(CharterPurpose::class)], 'adults' => ['required', 'integer', 'min:1', 'max:20'], 'children' => ['required', 'integer', 'min:0', 'max:20'], 'infants' => ['required', 'integer', 'min:0', 'max:20'], 'approximate_baggage' => ['nullable', 'string', 'max:255'], 'preferred_helicopter_type' => ['nullable', 'string', 'max:100'], 'budget_amount' => ['nullable', 'integer', 'min:0'], 'hotel_required' => ['sometimes', 'boolean'], 'luxury_car_required' => ['sometimes', 'boolean'], 'ground_transportation_required' => ['sometimes', 'boolean'], 'special_assistance' => ['nullable', 'string', 'max:2000'], 'notes' => ['nullable', 'string', 'max:5000'],
            'segments' => ['required', 'array', 'min:1', 'max:10'], 'segments.*.origin_text' => ['required', 'string', 'max:150'], 'segments.*.destination_text' => ['required', 'string', 'max:150'], 'segments.*.origin_location_id' => ['nullable', 'integer', 'exists:locations,id'], 'segments.*.destination_location_id' => ['nullable', 'integer', 'exists:locations,id'], 'segments.*.departure_date' => ['required', 'date', 'after_or_equal:today'], 'segments.*.preferred_departure_time' => ['nullable', 'date_format:H:i'],
        ];
    }
}
