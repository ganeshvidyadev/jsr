<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ConfigureFlightRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('pricing.override') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'company_address' => ['required', 'string', 'max:2000'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'contact_email' => ['required', 'email:rfc', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'privacy_url' => ['required', 'url:http,https', 'max:2000'],
            'terms_url' => ['required', 'url:http,https', 'max:2000'],
            'cancellation_url' => ['required', 'url:http,https', 'max:2000'],
            'weather_url' => ['required', 'url:http,https', 'max:2000'],
            'permission_url' => ['required', 'url:http,https', 'max:2000'],
            'permission_per_site' => ['nullable', 'decimal:0,2', 'min:0', 'max:99999999'],
            'tax_basis_points' => ['required', 'integer', 'between:0,10000'],
            'charges' => ['required', 'array:landing,airport_handling,ground_handling,crew,waiting,brokerage,other'],
            'charges.*' => ['required', 'decimal:0,2', 'min:0', 'max:99999999'],
        ];
    }
}
