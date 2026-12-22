<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Enums\Permission;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommunicationMessageRequest;
use App\Jobs\SendCommunicationMessage;
use App\Models\CommunicationMessage;
use App\Models\CommunicationTemplate;
use App\Models\Customer;
use App\Models\Operator;
use App\Models\User;
use App\Services\CommunicationTemplateService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Admin email centre: synced inbox, sent mail with delivery status, templates, and single/bulk compose.
 */
class CommunicationController extends Controller
{
    public function inbox(Request $request): View
    {
        $this->authorizeCommunications($request);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:255'], 'filter' => ['nullable', 'in:unread,read']]);

        $messages = CommunicationMessage::query()->inbound()
            ->when($filters['filter'] ?? null, fn (Builder $query, string $filter) => $query->where('is_read', $filter === 'read'))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $this->search($query, $search, ['from_email', 'from_name', 'subject']))
            ->orderByDesc('received_at')->orderByDesc('id')
            ->paginate(25)->withQueryString();

        return view('admin.communications.inbox', ['messages' => $messages]);
    }

    public function sent(Request $request): View
    {
        $this->authorizeCommunications($request);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:255'], 'status' => ['nullable', 'in:queued,sent,failed'], 'batch' => ['nullable', 'uuid']]);

        $messages = CommunicationMessage::query()->outbound()->with('sender', 'operator', 'customer', 'template')
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['batch'] ?? null, fn (Builder $query, string $batch) => $query->where('batch_id', $batch))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $this->search($query, $search, ['to', 'subject']))
            ->latest('id')
            ->paginate(25)->withQueryString();

        return view('admin.communications.sent', ['messages' => $messages]);
    }

    public function create(Request $request, CommunicationTemplateService $templates): View
    {
        $this->authorizeCommunications($request);
        $original = $request->integer('reply_to') ? CommunicationMessage::query()->findOrFail($request->integer('reply_to')) : null;
        $selectedTemplate = $request->integer('template_id')
            ? CommunicationTemplate::query()->find($request->integer('template_id'))
            : null;

        $availableTemplates = CommunicationTemplate::query()
            ->where('category', 'general')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $operatorCount = $this->operatorRecipients()->count();
        $customerCount = $this->customerRecipients($templates)->count();
        $staffCount = $this->staffUserRecipients(['super-admin', 'admin', 'sales'], $templates)->count();

        $defaultRecipientType = $original
            ? StoreCommunicationMessageRequest::RecipientCustom
            : ($selectedTemplate && in_array($selectedTemplate->audience, ['operators', 'customers', 'users', 'custom'], true)
                ? $selectedTemplate->audience
                : $request->query('to', StoreCommunicationMessageRequest::RecipientCustom));

        $prefillBodyHtml = '';
        if ($selectedTemplate) {
            $prefillBodyHtml = $selectedTemplate->body_html;
        } elseif ($original) {
            $quote = "\n\n----- On ".($original->received_at ? $original->received_at->format('d M Y, H:i').' IST' : '').', '.($original->from_name ?: $original->from_email)." wrote -----\n> ".str_replace("\n", "\n> ", trim($original->excerpt(2000)));
            $prefillBodyHtml = nl2br(e($quote), false);
        }

        return view('admin.communications.create', [
            'original' => $original,
            'templates' => $availableTemplates,
            'selectedTemplate' => $selectedTemplate,
            'audienceCatalog' => $templates->audienceVariableCatalog(),
            'operatorRecipientCount' => $operatorCount,
            'customerRecipientCount' => $customerCount,
            'staffRecipientCount' => $staffCount,
            'prefill' => [
                'recipient_type' => $defaultRecipientType,
                'recipients' => $original ? (string) $original->from_email : '',
                'subject' => $selectedTemplate
                    ? $selectedTemplate->subject
                    : ($original ? (Str::startsWith((string) $original->subject, 'Re:') ? $original->subject : 'Re: '.$original->subject) : ''),
                'body' => $original ? "\n\n----- On ".($original->received_at ? $original->received_at->format('d M Y, H:i').' IST' : '').', '.($original->from_name ?: $original->from_email)." wrote -----\n> ".str_replace("\n", "\n> ", trim($original->excerpt(2000))) : '',
                'body_html' => $prefillBodyHtml,
            ],
        ]);
    }

    public function store(StoreCommunicationMessageRequest $request, CommunicationTemplateService $templates): RedirectResponse
    {
        $data = $request->validated();
        $recipientType = $data['recipient_type'];

        $recipients = match ($recipientType) {
            StoreCommunicationMessageRequest::RecipientOperators => $this->operatorRecipients()
                ->get()
                ->map(fn (Operator $operator): array => [
                    'email' => $operator->email,
                    'operator_id' => $operator->id,
                    'customer_id' => null,
                    'variables' => $templates->resolveOperatorVariables($operator),
                ]),
            StoreCommunicationMessageRequest::RecipientCustomers => $this->customerRecipients($templates),
            StoreCommunicationMessageRequest::RecipientUsers => $this->staffUserRecipients(
                $data['user_roles'] ?? ['super-admin', 'admin', 'sales'],
                $templates
            ),
            default => collect($data['recipient_emails'])->map(fn (string $email): array => [
                'email' => $email,
                'operator_id' => Operator::query()->where('email', $email)->value('id'),
                'customer_id' => Customer::query()->where('email', $email)->value('id'),
                'variables' => ['email' => $email],
            ]),
        };

        if ($recipients->isEmpty()) {
            $emptyMessage = match ($recipientType) {
                StoreCommunicationMessageRequest::RecipientOperators => 'No helicopter operator has an email address yet.',
                StoreCommunicationMessageRequest::RecipientCustomers => 'No customer has an email address yet.',
                StoreCommunicationMessageRequest::RecipientUsers => 'No matching website user has an email address yet.',
                default => 'Enter at least one email address.',
            };

            return back()->withInput()->withErrors(['recipient_type' => $emptyMessage]);
        }

        $batchId = $recipients->count() > 1 ? (string) Str::uuid() : null;
        $isHtmlInput = ! empty($data['body_html']);
        $rawHtml = $isHtmlInput
            ? $templates->sanitizeHtml((string) $data['body_html'])
            : nl2br(e((string) $data['body']), false);
        $rawSubject = (string) $data['subject'];
        $manualVariables = $data['variables'] ?? [];
        $domain = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'jsr.local';
        $isBulk = $recipientType !== StoreCommunicationMessageRequest::RecipientCustom;

        $messages = DB::transaction(fn () => $recipients->map(function (array $recipient) use (
            $data,
            $recipientType,
            $batchId,
            $isHtmlInput,
            $rawHtml,
            $rawSubject,
            $manualVariables,
            $isBulk,
            $domain,
            $request,
            $templates
        ): CommunicationMessage {
            $vars = $isBulk
                ? [...$manualVariables, ...$recipient['variables']]
                : [...$recipient['variables'], ...$manualVariables];

            $renderedSubject = $templates->render($rawSubject, $vars, false);
            $renderedHtml = $templates->render($rawHtml, $vars, true);
            $renderedText = $isHtmlInput
                ? trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</li>'], ["\n", "\n", "\n", "\n\n", "\n"], $renderedHtml))))
                : $templates->render((string) $data['body'], $vars, false);

            return CommunicationMessage::query()->create([
                'direction' => MessageDirection::Outbound,
                'recipient_type' => $recipientType,
                'message_id' => '<'.Str::uuid().'@'.$domain.'>',
                'from_email' => config('mail.from.address'),
                'from_name' => config('mail.from.name'),
                'to' => [$recipient['email']],
                'cc' => $data['cc_emails'] ?? [],
                'subject' => $renderedSubject,
                'body_text' => $renderedText,
                'body_html' => $renderedHtml,
                'is_read' => true,
                'status' => MessageStatus::Queued,
                'batch_id' => $batchId,
                'sent_by_user_id' => $request->user()->id,
                'operator_id' => $recipient['operator_id'],
                'customer_id' => $recipient['customer_id'],
                'reply_to_id' => $data['reply_to_id'] ?? null,
                'communication_template_id' => $data['template_id'] ?? null,
            ]);
        }));

        $messages->each(fn (CommunicationMessage $message) => SendCommunicationMessage::dispatch($message)->afterCommit());

        return redirect()
            ->route('admin.communications.sent', $batchId ? ['batch' => $batchId] : [])
            ->with('status', $messages->count() === 1 ? 'Email queued for sending.' : $messages->count().' emails queued for sending.');
    }

    public function show(Request $request, CommunicationMessage $message): View
    {
        $this->authorizeCommunications($request);
        if ($message->isInbound() && ! $message->is_read) {
            $message->update(['is_read' => true]);
        }

        return view('admin.communications.show', ['message' => $message->load('sender', 'operator', 'customer', 'template', 'replyTo')]);
    }

    public function toggleRead(Request $request, CommunicationMessage $message): RedirectResponse
    {
        $this->authorizeCommunications($request);
        abort_unless($message->isInbound(), 404);
        $message->update(['is_read' => ! $message->is_read]);

        return $message->is_read
            ? back()->with('status', 'Marked as read.')
            : redirect()->route('admin.communications.inbox')->with('status', 'Marked as unread.');
    }

    public function retry(Request $request, CommunicationMessage $message): RedirectResponse
    {
        $this->authorizeCommunications($request);
        abort_unless($message->status === MessageStatus::Failed, 409);
        $message->update(['status' => MessageStatus::Queued, 'error' => null]);
        SendCommunicationMessage::dispatch($message);

        return back()->with('status', 'Email queued again.');
    }

    public function sync(Request $request): RedirectResponse
    {
        $this->authorizeCommunications($request);
        $failed = Artisan::call('communications:sync-inbox', ['--limit' => 50]) !== 0;

        return back()->with($failed ? 'error' : 'status', trim(Artisan::output()) ?: ($failed ? 'Inbox sync failed.' : 'Inbox is up to date.'));
    }

    public function runReminders(Request $request): RedirectResponse
    {
        $this->authorizeCommunications($request);
        Artisan::call('flights:send-reminders');

        return back()->with('status', trim(Artisan::output()) ?: 'Reminder check finished.');
    }

    /**
     * @return Builder<Operator>
     */
    private function operatorRecipients(): Builder
    {
        return Operator::query()->whereNotNull('email')->where('email', '!=', '');
    }

    /**
     * @return Collection<int, array{email: string, operator_id: ?int, customer_id: ?int, variables: array<string, string>}>
     */
    private function customerRecipients(CommunicationTemplateService $templates): Collection
    {
        $byEmail = collect();

        Customer::query()
            ->with('user')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->get()
            ->each(function (Customer $customer) use ($byEmail, $templates): void {
                $key = strtolower(trim((string) $customer->email));
                if ($key === '') {
                    return;
                }
                $byEmail->put($key, [
                    'email' => trim((string) $customer->email),
                    'operator_id' => null,
                    'customer_id' => $customer->id,
                    'variables' => $templates->resolveCustomerVariables($customer, $customer->user),
                ]);
            });

        User::query()
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', UserRole::Customer->value))
            ->with('customer')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->get()
            ->each(function (User $user) use ($byEmail, $templates): void {
                $key = strtolower(trim((string) $user->email));
                if ($key === '' || $byEmail->has($key)) {
                    return;
                }
                $byEmail->put($key, [
                    'email' => trim((string) $user->email),
                    'operator_id' => null,
                    'customer_id' => $user->customer?->id,
                    'variables' => $templates->resolveCustomerVariables($user->customer, $user),
                ]);
            });

        return $byEmail->values();
    }

    /**
     * @param  list<string>  $roles
     * @return Collection<int, array{email: string, operator_id: ?int, customer_id: ?int, variables: array<string, string>}>
     */
    private function staffUserRecipients(array $roles, CommunicationTemplateService $templates): Collection
    {
        if ($roles === []) {
            $roles = ['super-admin', 'admin', 'sales'];
        }

        return User::query()
            ->whereHas('roles', fn (Builder $query): Builder => $query->whereIn('name', $roles))
            ->with(['roles', 'operator', 'assignedOperator'])
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->get()
            ->map(fn (User $user): array => [
                'email' => $user->email,
                'operator_id' => null,
                'customer_id' => null,
                'variables' => $templates->resolveUserVariables($user),
            ]);
    }

    /**
     * @param  Builder<CommunicationMessage>  $query
     * @param  list<string>  $columns
     */
    private function search(Builder $query, string $search, array $columns): void
    {
        $query->where(function (Builder $query) use ($search, $columns): void {
            foreach ($columns as $column) {
                $query->orWhere($column, 'like', '%'.$search.'%');
            }
        });
    }

    private function authorizeCommunications(Request $request): void
    {
        abort_unless($request->user()?->can(Permission::ManageCommunications->value), 403);
    }
}
