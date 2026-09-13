<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReviewFlightRequest extends FormRequest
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
            'decision' => ['required', 'in:approve,reject'],
            'notes' => ['nullable', 'required_if:decision,reject', 'string', 'max:5000'],
            'aircraft_id' => ['exclude_unless:decision,approve', 'required', 'integer', 'exists:aircraft,id'],
            'hourly_price' => ['exclude_unless:decision,approve', 'required', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'flight_hours' => ['exclude_unless:decision,approve', 'required', 'numeric', 'gt:0', 'max:1000'],
            'ferry_hours' => ['exclude_unless:decision,approve', 'required', 'numeric', 'between:0,1000'],
            'availability_confirmed' => ['exclude_unless:decision,approve', 'accepted'],
            'valid_until' => ['exclude_unless:decision,approve', 'required', 'date', 'after:now', 'before:'.$this->route('assignment')->quotation->departure_at->toDateTimeString()],
            'charges' => ['exclude_unless:decision,approve', 'required', 'array:positioning,landing,airport_handling,ground_handling,crew,waiting,permission,brokerage,other,tax'],
            'charges.*' => ['required', 'decimal:0,2', 'min:0', 'max:99999999'],
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }
}
