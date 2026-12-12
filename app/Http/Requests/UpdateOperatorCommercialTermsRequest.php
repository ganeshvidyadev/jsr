<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

class UpdateOperatorCommercialTermsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        self::prepareCommercialInput($this);
    }

    /**
     * Normalize cancellation slabs submitted from the commercial terms builder.
     */
    public static function prepareCommercialInput(Request $request): void
    {
        $rawSlabs = $request->input('cancellation_slabs');
        if (! is_array($rawSlabs)) {
            return;
        }

        $slabs = [];
        foreach ($rawSlabs as $slab) {
            if (! is_array($slab)) {
                continue;
            }
            $window = trim((string) ($slab['window'] ?? ''));
            $penalty = $slab['penalty_percent'] ?? null;
            $penaltyStr = is_string($penalty) ? trim($penalty) : (string) $penalty;

            if ($window === '' && $penaltyStr === '') {
                continue;
            }

            $slabs[] = [
                'window' => $window,
                'penalty_percent' => is_numeric($penaltyStr) ? (float) $penaltyStr : $penaltyStr,
            ];
        }

        $request->merge(['cancellation_slabs' => $slabs !== [] ? $slabs : null]);
    }

    /**
     * Shared validation rules for operator commercial terms and cancellation policy.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public static function commercialRules(): array
    {
        return [
            'payment_terms' => ['nullable', 'string', 'max:3000'],
            'quotation_validity_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'default_minimum_hours' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'default_crew_halt_charge' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'default_night_halt_charge' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'default_baggage_allowance_kg' => ['nullable', 'numeric', 'min:0', 'max:1000'],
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
        return $this->user()?->can('update', $this->route('operator')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return self::commercialRules();
    }
}
