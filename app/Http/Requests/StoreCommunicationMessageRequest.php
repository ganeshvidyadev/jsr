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
     * Split free-text recipient, cc, and bcc fields into deduplicated address lists.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'action' => $this->input('action') === 'draft' ? 'draft' : 'send',
            'recipient_emails' => $this->addressList($this->input('recipients')),
            'cc_emails' => $this->addressList($this->input('cc')),
            'bcc_emails' => $this->addressList($this->input('bcc')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isDraft = $this->input('action') === 'draft';

        return [
            'action' => ['required', Rule::in(['send', 'draft'])],
            'draft_id' => ['nullable', 'integer', 'exists:communication_messages,id'],
            'mail_account_id' => ['nullable', 'integer', Rule::exists('mail_accounts', 'id')->where('is_active', true)],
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
            'recipient_emails' => $isDraft
                ? ['array', 'max:200']
                : ['exclude_unless:recipient_type,'.self::RecipientCustom, 'required', 'array', 'min:1', 'max:200'],
            'recipient_emails.*' => ['email:rfc', 'max:255'],
            'user_roles' => ['nullable', 'array'],
            'user_roles.*' => ['string', Rule::in(['super-admin', 'admin', 'sales', 'operations', 'accounts'])],
            'cc' => ['nullable', 'string', 'max:2000'],
            'cc_emails' => ['array', 'max:20'],
            'cc_emails.*' => ['email:rfc', 'max:255'],
            'bcc' => ['nullable', 'string', 'max:2000'],
            'bcc_emails' => ['array', 'max:20'],
            'bcc_emails.*' => ['email:rfc', 'max:255'],
            'template_id' => ['nullable', 'integer', 'exists:communication_templates,id'],
            'variables' => ['nullable', 'array'],
            'variables.*' => ['nullable', 'string', 'max:2000'],
            'subject' => [$isDraft ? 'nullable' : 'required', 'string', 'max:255'],
            'body' => [$isDraft ? 'nullable' : 'required_without:body_html', 'nullable', 'string', 'max:20000'],
            'body_html' => [$isDraft ? 'nullable' : 'required_without:body', 'nullable', 'string', 'max:100000'],
            'reply_to_id' => ['nullable', 'integer', 'exists:communication_messages,id'],
            'redirect_to_thread' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => [
                'file',
                'max:10240',
                'mimes:pdf,doc,docx,xls,xlsx,csv,txt,jpg,jpeg,png,webp,gif,zip',
            ],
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
            'bcc_emails.*.email' => 'Bcc ":input" is not a valid email address.',
            'body.required_without' => 'Enter an email message.',
            'body_html.required_without' => 'Enter an email message.',
            'attachments.max' => 'You can attach up to 10 files per email.',
            'attachments.*.max' => 'Each attachment must be 10 MB or smaller.',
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
