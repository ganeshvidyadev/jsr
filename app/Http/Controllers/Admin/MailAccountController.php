<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\MailAccount;
use App\Services\CommunicationTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Manage company email accounts (e.g. info@jsraviation.co.in, bookings@jsraviation.co.in)
 * and switch the active/default mailbox in the admin communication module.
 */
class MailAccountController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeCommunications($request);

        $accounts = MailAccount::query()
            ->withCount([
                'messages as unread_count' => fn ($q) => $q->inbound()->whereNull('trashed_at')->where('is_read', false),
                'messages as total_messages_count' => fn ($q) => $q->whereNull('trashed_at'),
            ])
            ->orderByDesc('is_default')
            ->orderBy('email')
            ->get();

        return view('admin.communications.accounts.index', [
            'accounts' => $accounts,
            'envFromAddress' => config('mail.from.address'),
            'envFromName' => config('mail.from.name'),
            'envImapHost' => config('imap.accounts.'.config('imap.default').'.host'),
            'envImapUsername' => config('imap.accounts.'.config('imap.default').'.username'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeCommunications($request);

        return view('admin.communications.accounts.form', [
            'account' => new MailAccount([
                'from_name' => config('mail.from.name', 'JSR Aviation'),
                'smtp_port' => 465,
                'smtp_encryption' => 'ssl',
                'imap_port' => 993,
                'imap_encryption' => 'ssl',
                'imap_validate_cert' => true,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(Request $request, CommunicationTemplateService $templates): RedirectResponse
    {
        $this->authorizeCommunications($request);
        $data = $this->validateAccount($request, $templates);

        DB::transaction(function () use ($data): void {
            $isFirst = ! MailAccount::query()->exists();
            if ($data['is_default'] || $isFirst) {
                MailAccount::query()->update(['is_default' => false]);
                $data['is_default'] = true;
            }

            MailAccount::query()->create($data);
        });

        return redirect()
            ->route('admin.communications.accounts.index')
            ->with('status', "Email account {$data['email']} added.");
    }

    public function edit(Request $request, MailAccount $account): View
    {
        $this->authorizeCommunications($request);

        return view('admin.communications.accounts.form', [
            'account' => $account,
        ]);
    }

    public function update(Request $request, MailAccount $account, CommunicationTemplateService $templates): RedirectResponse
    {
        $this->authorizeCommunications($request);
        $data = $this->validateAccount($request, $templates, $account);

        if (blank($data['smtp_password'])) {
            unset($data['smtp_password']);
        }
        if (blank($data['imap_password'])) {
            unset($data['imap_password']);
        }

        DB::transaction(function () use ($account, $data): void {
            if ($data['is_default']) {
                MailAccount::query()->whereKeyNot($account->id)->update(['is_default' => false]);
            }

            $account->update($data);
        });

        return redirect()
            ->route('admin.communications.accounts.index')
            ->with('status', "Email account {$account->email} updated.");
    }

    public function destroy(Request $request, MailAccount $account): RedirectResponse
    {
        $this->authorizeCommunications($request);
        $email = $account->email;
        $wasDefault = $account->is_default;
        $account->delete();

        if ($wasDefault) {
            MailAccount::query()->active()->orderBy('id')->first()?->update(['is_default' => true]);
        }

        if ((int) session('comm_active_account_id') === $account->id) {
            session()->forget('comm_active_account_id');
        }

        return redirect()
            ->route('admin.communications.accounts.index')
            ->with('status', "Email account {$email} removed.");
    }

    public function makeDefault(Request $request, MailAccount $account): RedirectResponse
    {
        $this->authorizeCommunications($request);

        DB::transaction(function () use ($account): void {
            MailAccount::query()->update(['is_default' => false]);
            $account->update(['is_default' => true, 'is_active' => true]);
        });

        return back()->with('status', "{$account->email} is now the default sending email.");
    }

    /**
     * Switch the active mailbox filter in session (used by the topbar account switcher).
     */
    public function switchActive(Request $request): RedirectResponse
    {
        $this->authorizeCommunications($request);
        $accountId = $request->input('account_id');

        if ($accountId === 'all' || blank($accountId)) {
            session()->forget('comm_active_account_id');

            return back()->with('status', 'Showing all email accounts.');
        }

        $account = MailAccount::query()->active()->findOrFail((int) $accountId);
        session(['comm_active_account_id' => $account->id]);

        return back()->with('status', "Switched mailbox view to {$account->email}.");
    }

    public function syncAccount(Request $request, MailAccount $account): RedirectResponse
    {
        $this->authorizeCommunications($request);
        $failed = Artisan::call('communications:sync-inbox', ['--account' => $account->id, '--limit' => 50]) !== 0;

        return back()->with(
            $failed ? 'error' : 'status',
            trim(Artisan::output()) ?: ($failed ? "Sync failed for {$account->email}." : "{$account->email} is up to date.")
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAccount(Request $request, CommunicationTemplateService $templates, ?MailAccount $existing = null): array
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email:rfc',
                'max:255',
                Rule::unique('mail_accounts', 'email')->ignore($existing?->id),
            ],
            'from_name' => ['nullable', 'string', 'max:150'],
            'smtp_host' => ['nullable', 'string', 'max:255'],
            'smtp_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'smtp_encryption' => ['nullable', Rule::in(['ssl', 'tls'])],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:1000'],
            'imap_host' => ['nullable', 'string', 'max:255'],
            'imap_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'imap_encryption' => ['nullable', Rule::in(['ssl', 'tls'])],
            'imap_validate_cert' => ['nullable', 'boolean'],
            'imap_username' => ['nullable', 'string', 'max:255'],
            'imap_password' => ['nullable', 'string', 'max:1000'],
            'signature_html' => ['nullable', 'string', 'max:20000'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return [
            'label' => $validated['label'],
            'email' => strtolower(trim($validated['email'])),
            'from_name' => ($validated['from_name'] ?? null) ?: null,
            'smtp_host' => ($validated['smtp_host'] ?? null) ?: null,
            'smtp_port' => ($validated['smtp_port'] ?? null) ?: null,
            'smtp_encryption' => ($validated['smtp_encryption'] ?? null) ?: null,
            'smtp_username' => ($validated['smtp_username'] ?? null) ?: null,
            'smtp_password' => $validated['smtp_password'] ?? null,
            'imap_host' => ($validated['imap_host'] ?? null) ?: null,
            'imap_port' => ($validated['imap_port'] ?? null) ?: null,
            'imap_encryption' => ($validated['imap_encryption'] ?? null) ?: null,
            'imap_validate_cert' => $request->boolean('imap_validate_cert', true),
            'imap_username' => ($validated['imap_username'] ?? null) ?: null,
            'imap_password' => $validated['imap_password'] ?? null,
            'signature_html' => filled($validated['signature_html'] ?? null)
                ? $templates->sanitizeHtml((string) $validated['signature_html'])
                : null,
            'is_default' => $request->boolean('is_default', false),
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    private function authorizeCommunications(Request $request): void
    {
        abort_unless($request->user()?->can(Permission::ManageCommunications->value), 403);
    }
}
