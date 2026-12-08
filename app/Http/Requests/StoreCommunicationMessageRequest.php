<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommunicationMessageRequest extends FormRequest
{
    public const RecipientOperators = 'operators';

    public const RecipientCustomers = 'customers';

    public const RecipientUsers = 'users';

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
            'recipient_type' => [
                'required',
                Rule::in([
                    self::RecipientCustom,
                    self::RecipientOperators,
                    self::RecipientCustomers,
                    self::RecipientUsers,
                ]),
            ],
            'recipients' => ['nullable', 'string', 'max:10000'],
            'recipient_emails' => ['exclude_unless:recipient_type,'.self::RecipientCustom, 'required', 'array', 'min:1', 'max:200'],
            'recipient_emails.*' => ['email:rfc', 'max:255'],
            'user_roles' => ['nullable', 'array'],
            'user_roles.*' => ['string', Rule::in(['super-admin', 'admin', 'sales', 'operations', 'accounts'])],
            'cc' => ['nullable', 'string', 'max:2000'],
            'cc_emails' => ['array', 'max:20'],
            'cc_emails.*' => ['email:rfc', 'max:255'],
            'template_id' => ['nullable', 'integer', 'exists:communication_templates,id'],
            'variables' => ['nullable', 'array'],
            'variables.*' => ['nullable', 'string', 'max:2000'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required_without:body_html', 'nullable', 'string', 'max:20000'],
            'body_html' => ['required_without:body', 'nullable', 'string', 'max:100000'],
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
            'body.required_without' => 'Enter an email message.',
            'body_html.required_without' => 'Enter an email message.',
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
