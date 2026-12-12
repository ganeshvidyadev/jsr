<?php

namespace App\Http\Requests;

use App\Models\Operator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreOperatorRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $regions = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->input('operating_regions_text')) ?: [])));
        $this->merge(['operating_regions' => $regions ?: null]);
        UpdateOperatorCommercialTermsRequest::prepareCommercialInput($this);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Operator::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:180'],
            'legal_name' => ['nullable', 'string', 'max:180'],
            'contact_person' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'aviation_approval_details' => ['nullable', 'string', 'max:3000'],
            'insurance_information' => ['nullable', 'string', 'max:3000'],
            'base_location' => ['nullable', 'string', 'max:150'],
            'operating_regions' => ['nullable', 'array', 'max:50'],
            'operating_regions.*' => ['string', 'max:100'],
            'emergency_contact' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            ...UpdateOperatorCommercialTermsRequest::commercialRules(),
        ];
    }
}
