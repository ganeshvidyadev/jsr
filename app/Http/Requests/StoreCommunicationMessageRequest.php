<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCommunicationMessageRequest extends FormRequest
{
    public const RecipientOperators = 'operators';

    public const RecipientCustom = 'custom';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permission::ManageCommunications->value);
    }

    /**
     * Split the free-text recipient and cc fields into address lists.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'recipient_emails' => $this->addressList($this->input('recipients')),
            'cc_emails' => $this->addressList($this->input('cc')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recipient_type' => ['required', 'in:'.self::RecipientOperators.','.self::RecipientCustom],
            'recipients' => ['nullable', 'string', 'max:10000'],
            'recipient_emails' => ['exclude_unless:recipient_type,'.self::RecipientCustom, 'required', 'array', 'min:1', 'max:200'],
            'recipient_emails.*' => ['email:rfc', 'max:255'],
            'cc' => ['nullable', 'string', 'max:2000'],
            'cc_emails' => ['array', 'max:20'],
            'cc_emails.*' => ['email:rfc', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'reply_to_id' => ['nullable', 'integer', 'exists:communication_messages,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'recipient_emails.required' => 'Enter at least one email address.',
            'recipient_emails.*.email' => '":input" is not a valid email address.',
            'cc_emails.*.email' => 'Cc ":input" is not a valid email address.',
        ];
    }

    /**
     * @return list<string>
     */
    private function addressList(mixed $value): array
    {
        if (! is_string($value)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[\s,;]+/', $value) ?: []))));
    }
}
