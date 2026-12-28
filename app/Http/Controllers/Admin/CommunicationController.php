<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Enums\Permission;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommunicationMessageRequest;
use App\Jobs\SendCommunicationMessage;
use App\Models\CommunicationAttachment;
use App\Models\CommunicationMessage;
use App\Models\CommunicationTemplate;
use App\Models\Customer;
use App\Models\MailAccount;
use App\Models\Operator;
use App\Models\User;
use App\Services\CommunicationTemplateService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin email centre: multi-account Gmail-like inbox, threading, drafts, starred,
 * archive, trash, labels, attachments, sent mail preview, templates, and bulk compose.
 */
class CommunicationController extends Controller
{
    public function inbox(Request $request): View
    {
        $this->authorizeCommunications($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'filter' => ['nullable', 'in:unread,read,starred,attachments'],
            'label' => ['nullable', 'string', 'max:40'],
        ]);

        $activeAccountId = $this->activeAccountId($request);

        $messages = CommunicationMessage::query()
            ->inbound()
            ->notTrashed()
            ->where('is_archived', false)
            ->forAccount($activeAccountId)
            ->with(['mailAccount', 'attachments', 'operator', 'customer'])
            ->withCount('replies')
            ->when($filters['filter'] ?? null, function (Builder $query, string $filter): void {
                match ($filter) {
                    'unread' => $query->where('is_read', false),
                    'read' => $query->where('is_read', true),
                    'starred' => $query->where('is_starred', true),
                    'attachments' => $query->has('attachments'),
                    default => null,
                };
            })
            ->when($filters['label'] ?? null, fn (Builder $query, string $label) => $query->withLabel($label))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $this->search($query, $search, ['from_email', 'from_name', 'to', 'subject', 'body_text']))
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.communications.inbox', [
            'messages' => $messages,
            'folder' => 'inbox',
            'heading' => 'Inbox',
            'showSync' => true,
            'activeAccountId' => $activeAccountId,
        ]);
    }

    public function starred(Request $request): View
    {
        $this->authorizeCommunications($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'label' => ['nullable', 'string', 'max:40'],
        ]);
        $activeAccountId = $this->activeAccountId($request);

        $messages = CommunicationMessage::query()
            ->starred()
            ->forAccount($activeAccountId)
            ->with(['mailAccount', 'attachments', 'operator', 'customer'])
            ->withCount('replies')
            ->when($filters['label'] ?? null, fn (Builder $query, string $label) => $query->withLabel($label))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $this->search($query, $search, ['from_email', 'from_name', 'to', 'subject', 'body_text']))
            ->orderByRaw('COALESCE(received_at, sent_at, created_at) DESC')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.communications.inbox', [
            'messages' => $messages,
            'folder' => 'starred',
            'heading' => 'Starred',
            'showSync' => false,
            'activeAccountId' => $activeAccountId,
        ]);
    }

    public function archive(Request $request): View
    {
        $this->authorizeCommunications($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'label' => ['nullable', 'string', 'max:40'],
        ]);
        $activeAccountId = $this->activeAccountId($request);

        $messages = CommunicationMessage::query()
            ->archived()
            ->forAccount($activeAccountId)
            ->with(['mailAccount', 'attachments', 'operator', 'customer'])
            ->withCount('replies')
            ->when($filters['label'] ?? null, fn (Builder $query, string $label) => $query->withLabel($label))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $this->search($query, $search, ['from_email', 'from_name', 'to', 'subject', 'body_text']))
            ->orderByRaw('COALESCE(received_at, sent_at, created_at) DESC')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.communications.inbox', [
            'messages' => $messages,
            'folder' => 'archive',
            'heading' => 'Archived',
            'showSync' => false,
            'activeAccountId' => $activeAccountId,
        ]);
    }

    public function trash(Request $request): View
    {
        $this->authorizeCommunications($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $activeAccountId = $this->activeAccountId($request);

        $messages = CommunicationMessage::query()
            ->trashed()
            ->forAccount($activeAccountId)
            ->with(['mailAccount', 'attachments', 'operator', 'customer'])
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $this->search($query, $search, ['from_email', 'from_name', 'to', 'subject', 'body_text']))
            ->orderByDesc('trashed_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.communications.inbox', [
            'messages' => $messages,
            'folder' => 'trash',
            'heading' => 'Trash',
            'showSync' => false,
            'activeAccountId' => $activeAccountId,
        ]);
    }

    public function drafts(Request $request): View
    {
        $this->authorizeCommunications($request);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:255']]);
        $activeAccountId = $this->activeAccountId($request);

        $messages = CommunicationMessage::query()
            ->drafts()
            ->forAccount($activeAccountId)
            ->with(['mailAccount', 'attachments', 'sender'])
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $this->search($query, $search, ['to', 'draft_recipient_input', 'subject', 'body_text']))
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.communications.drafts', [
            'messages' => $messages,
            'activeAccountId' => $activeAccountId,
        ]);
    }

    public function sent(Request $request): View
    {
        $this->authorizeCommunications($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:queued,sent,failed'],
            'batch' => ['nullable', 'uuid'],
            'label' => ['nullable', 'string', 'max:40'],
        ]);
        $activeAccountId = $this->activeAccountId($request);

        $messages = CommunicationMessage::query()
            ->outbound()
            ->notTrashed()
            ->forAccount($activeAccountId)
            ->with(['sender', 'operator', 'customer', 'template', 'mailAccount', 'attachments'])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['batch'] ?? null, fn (Builder $query, string $batch) => $query->where('batch_id', $batch))
            ->when($filters['label'] ?? null, fn (Builder $query, string $label) => $query->withLabel($label))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $this->search($query, $search, ['from_email', 'to', 'cc', 'subject', 'body_text']))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.communications.sent', [
            'messages' => $messages,
            'activeAccountId' => $activeAccountId,
        ]);
    }

    public function create(Request $request, CommunicationTemplateService $templates): View
    {
        $this->authorizeCommunications($request);

        $draft = $request->integer('draft')
            ? CommunicationMessage::query()->drafts()->with('attachments')->findOrFail($request->integer('draft'))
            : null;

        $originalId = $request->integer('reply_to') ?: $draft?->reply_to_id;
        $original = $originalId ? CommunicationMessage::query()->with('mailAccount')->findOrFail($originalId) : null;
        $mode = in_array($request->query('mode'), ['reply', 'reply_all', 'forward'], true)
            ? (string) $request->query('mode')
            : 'reply';

        $selectedTemplate = $request->integer('template_id')
            ? CommunicationTemplate::query()->find($request->integer('template_id'))
            : ($draft?->communication_template_id ? CommunicationTemplate::query()->find($draft->communication_template_id) : null);

        $availableTemplates = CommunicationTemplate::query()
            ->where('category', 'general')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $mailAccounts = MailAccount::query()->active()->orderByDesc('is_default')->orderBy('email')->get();
        $activeAccountId = $this->activeAccountId($request);
        $selectedAccountId = $draft?->mail_account_id
            ?? $original?->mail_account_id
            ?? $activeAccountId
            ?? $mailAccounts->first()?->id;

        $operatorCount = $this->operatorRecipients()->count();
        $customerCount = $this->customerRecipients($templates)->count();
        $staffCount = $this->staffUserRecipients(['super-admin', 'admin', 'sales'], $templates)->count();

        $defaultRecipientType = $draft?->recipient_type
            ?? ($original
                ? StoreCommunicationMessageRequest::RecipientCustom
                : ($selectedTemplate && in_array($selectedTemplate->audience, ['operators', 'customers', 'users', 'custom'], true)
                    ? $selectedTemplate->audience
                    : $request->query('to', StoreCommunicationMessageRequest::RecipientCustom)));

        $replyAddresses = $this->buildReplyAddresses($original, $mode, $mailAccounts);
        $prefillSubject = '';
        $prefillBodyHtml = '';
        $prefillBodyText = '';

        if ($draft) {
            $prefillSubject = (string) $draft->subject;
            $prefillBodyHtml = (string) ($draft->body_html ?: nl2br(e((string) $draft->body_text), false));
            $prefillBodyText = (string) $draft->body_text;
        } elseif ($selectedTemplate) {
            $prefillSubject = $selectedTemplate->subject;
            $prefillBodyHtml = $selectedTemplate->body_html;
        } elseif ($original) {
            $prefillSubject = $mode === 'forward'
                ? (Str::startsWith((string) $original->subject, 'Fwd:') ? $original->subject : 'Fwd: '.$original->subject)
                : (Str::startsWith((string) $original->subject, 'Re:') ? $original->subject : 'Re: '.$original->subject);

            $prefillBodyHtml = $this->buildQuotedReplyHtml($original, $mode);
            $prefillBodyText = $this->buildQuotedReplyText($original, $mode);
        }

        return view('admin.communications.create', [
            'original' => $original,
            'draft' => $draft,
            'replyMode' => $mode,
            'mailAccounts' => $mailAccounts,
            'selectedAccountId' => $selectedAccountId,
            'templates' => $availableTemplates,
            'selectedTemplate' => $selectedTemplate,
            'audienceCatalog' => $templates->audienceVariableCatalog(),
            'operatorRecipientCount' => $operatorCount,
            'customerRecipientCount' => $customerCount,
            'staffRecipientCount' => $staffCount,
            'prefill' => [
                'recipient_type' => $defaultRecipientType,
                'recipients' => $draft
                    ? ($draft->draft_recipient_input ?: implode(', ', $draft->to ?? []))
                    : $replyAddresses['to'],
                'cc' => $draft ? implode(', ', $draft->cc ?? []) : $replyAddresses['cc'],
                'bcc' => $draft ? implode(', ', $draft->bcc ?? []) : '',
                'subject' => $prefillSubject,
                'body' => $prefillBodyText,
                'body_html' => $prefillBodyHtml,
            ],
        ]);
    }

    public function store(StoreCommunicationMessageRequest $request, CommunicationTemplateService $templates): RedirectResponse
    {
        $data = $request->validated();
        $isDraft = $data['action'] === 'draft';
        $recipientType = $data['recipient_type'];
        $selectedAccount = ! empty($data['mail_account_id'])
            ? MailAccount::query()->active()->find((int) $data['mail_account_id'])
            : MailAccount::defaultAccount();

        $fromEmail = $selectedAccount?->email ?: config('mail.from.address');
        $fromName = $selectedAccount?->displayName() ?: config('mail.from.name');
        $domain = Str::after((string) $fromEmail, '@') ?: (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'jsr.local');

        $replyToMessage = ! empty($data['reply_to_id'])
            ? CommunicationMessage::query()->find((int) $data['reply_to_id'])
            : null;

        $isHtmlInput = ! empty($data['body_html']);
        $rawHtml = $isHtmlInput
            ? $templates->sanitizeHtml((string) $data['body_html'])
            : (filled($data['body'] ?? null) ? nl2br(e((string) $data['body']), false) : '');
        $rawText = $isHtmlInput
            ? $this->htmlToPlainText($rawHtml)
            : (string) ($data['body'] ?? '');

        if ($isDraft) {
            $draft = ! empty($data['draft_id'])
                ? CommunicationMessage::query()->drafts()->findOrFail((int) $data['draft_id'])
                : new CommunicationMessage;

            $draft->fill([
                'direction' => MessageDirection::Outbound,
                'mail_account_id' => $selectedAccount?->id,
                'recipient_type' => $recipientType,
                'draft_recipient_input' => (string) ($data['recipients'] ?? ''),
                'from_email' => $fromEmail,
                'from_name' => $fromName,
                'to' => $data['recipient_emails'] ?? [],
                'cc' => $data['cc_emails'] ?? [],
                'bcc' => $data['bcc_emails'] ?? [],
                'subject' => (string) ($data['subject'] ?? ''),
                'body_text' => $rawText,
                'body_html' => $rawHtml,
                'is_read' => true,
                'status' => MessageStatus::Draft,
                'sent_by_user_id' => $request->user()->id,
                'reply_to_id' => $replyToMessage?->id,
                'thread_id' => $replyToMessage?->threadKey(),
                'communication_template_id' => $data['template_id'] ?? null,
            ]);
            $draft->save();

            $this->storeUploadedAttachments($request->file('attachments', []), collect([$draft]));

            return redirect()
                ->route('admin.communications.drafts')
                ->with('status', 'Draft saved.');
        }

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
        $rawSubject = (string) $data['subject'];
        $manualVariables = $data['variables'] ?? [];
        $isBulk = $recipientType !== StoreCommunicationMessageRequest::RecipientCustom;

        $existingDraft = ! empty($data['draft_id'])
            ? CommunicationMessage::query()->drafts()->with('attachments')->find((int) $data['draft_id'])
            : null;

        $messages = DB::transaction(fn () => $recipients->map(function (array $recipient, int $index) use (
            $data,
            $recipientType,
            $batchId,
            $isHtmlInput,
            $rawHtml,
            $rawSubject,
            $manualVariables,
            $isBulk,
            $domain,
            $fromEmail,
            $fromName,
            $selectedAccount,
            $replyToMessage,
            $existingDraft,
            $request,
            $templates
        ): CommunicationMessage {
            $vars = $isBulk
                ? [...$manualVariables, ...$recipient['variables']]
                : [...$recipient['variables'], ...$manualVariables];

            $renderedSubject = $templates->render($rawSubject, $vars, false);
            $renderedHtml = $templates->render($rawHtml, $vars, true);
            $renderedText = $isHtmlInput
                ? $this->htmlToPlainText($renderedHtml)
                : $templates->render((string) $data['body'], $vars, false);

            $messageId = '<'.Str::uuid().'@'.$domain.'>';
            $inReplyTo = $replyToMessage?->message_id;
            $references = $replyToMessage
                ? array_values(array_unique(array_filter([
                    ...($replyToMessage->references ?? []),
                    $replyToMessage->message_id,
                ])))
                : [];
            $threadId = $replyToMessage ? $replyToMessage->threadKey() : $messageId;

            $attributes = [
                'direction' => MessageDirection::Outbound,
                'mail_account_id' => $selectedAccount?->id,
                'recipient_type' => $recipientType,
                'draft_recipient_input' => null,
                'message_id' => $messageId,
                'thread_id' => $threadId,
                'in_reply_to' => $inReplyTo,
                'references' => $references ?: null,
                'from_email' => $fromEmail,
                'from_name' => $fromName,
                'to' => [$recipient['email']],
                'cc' => $data['cc_emails'] ?? [],
                'bcc' => $data['bcc_emails'] ?? [],
                'subject' => $renderedSubject,
                'body_text' => $renderedText,
                'body_html' => $renderedHtml,
                'is_read' => true,
                'status' => MessageStatus::Queued,
                'batch_id' => $batchId,
                'sent_by_user_id' => $request->user()->id,
                'operator_id' => $recipient['operator_id'],
                'customer_id' => $recipient['customer_id'],
                'reply_to_id' => $replyToMessage?->id,
                'communication_template_id' => $data['template_id'] ?? null,
            ];

            if ($existingDraft && $index === 0) {
                $existingDraft->update($attributes);

                return $existingDraft->fresh();
            }

            $created = CommunicationMessage::query()->create($attributes);

            if ($existingDraft && $index > 0) {
                foreach ($existingDraft->attachments as $draftAttachment) {
                    $created->attachments()->create($draftAttachment->only([
                        'disk', 'path', 'filename', 'mime_type', 'size', 'content_id', 'is_inline',
                    ]));
                }
            }

            return $created;
        }));

        $this->storeUploadedAttachments($request->file('attachments', []), $messages);

        $messages->each(fn (CommunicationMessage $message) => SendCommunicationMessage::dispatch($message)->afterCommit());

        if ($request->boolean('redirect_to_thread') && $replyToMessage && $messages->count() === 1) {
            return redirect()
                ->route('admin.communications.show', $replyToMessage)
                ->with('status', 'Reply queued for sending.');
        }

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

        $message->load(['sender', 'operator', 'customer', 'template', 'replyTo', 'mailAccount', 'attachments']);
        $thread = $message->conversationThread();

        if ($thread->isEmpty()) {
            $thread = collect([$message]);
        }

        $threadPreviews = [];
        foreach ($thread as $threadMessage) {
            if (! $threadMessage->isInbound()) {
                $threadPreviews[$threadMessage->id] = view('emails.communication', [
                    'communication' => $threadMessage,
                ])->render();
            }
        }

        $mailAccounts = MailAccount::query()->active()->orderByDesc('is_default')->orderBy('email')->get();
        $latestMessage = $thread->last() ?: $message;
        $replyDefaults = $this->buildReplyAddresses($latestMessage, 'reply', $mailAccounts);
        $replyAllDefaults = $this->buildReplyAddresses($latestMessage, 'reply_all', $mailAccounts);

        $defaultReplyAccountId = $latestMessage->mail_account_id
            ?? $mailAccounts->first()?->id;

        return view('admin.communications.show', [
            'message' => $message,
            'thread' => $thread,
            'threadPreviews' => $threadPreviews,
            'mailAccounts' => $mailAccounts,
            'defaultReplyAccountId' => $defaultReplyAccountId,
            'latestMessage' => $latestMessage,
            'replyDefaults' => $replyDefaults,
            'replyAllDefaults' => $replyAllDefaults,
            'availableLabels' => CommunicationMessage::AVAILABLE_LABELS,
        ]);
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

    public function toggleStar(Request $request, CommunicationMessage $message): RedirectResponse
    {
        $this->authorizeCommunications($request);
        $message->update(['is_starred' => ! $message->is_starred]);

        return back()->with('status', $message->is_starred ? 'Starred.' : 'Star removed.');
    }

    public function toggleArchive(Request $request, CommunicationMessage $message): RedirectResponse
    {
        $this->authorizeCommunications($request);
        $message->update(['is_archived' => ! $message->is_archived]);

        return $message->is_archived
            ? redirect()->route('admin.communications.inbox')->with('status', 'Archived.')
            : back()->with('status', 'Moved back to Inbox.');
    }

    public function updateLabels(Request $request, CommunicationMessage $message): RedirectResponse
    {
        $this->authorizeCommunications($request);
        $data = $request->validate([
            'labels' => ['nullable', 'array', 'max:10'],
            'labels.*' => ['string', 'max:40'],
        ]);

        $clean = array_values(array_unique(array_filter(array_map(
            static fn (string $label): string => strtolower(trim(preg_replace('/[^a-zA-Z0-9_-]/', '', $label) ?? '')),
            $data['labels'] ?? []
        ))));

        $message->update(['labels' => $clean ?: null]);

        return back()->with('status', 'Labels updated.');
    }

    public function moveToTrash(Request $request, CommunicationMessage $message): RedirectResponse
    {
        $this->authorizeCommunications($request);
        $message->update(['trashed_at' => now(), 'is_archived' => false]);

        $redirect = $message->isDraft()
            ? 'admin.communications.drafts'
            : ($message->isInbound() ? 'admin.communications.inbox' : 'admin.communications.sent');

        return redirect()->route($redirect)->with('status', 'Moved to Trash.');
    }

    public function restore(Request $request, CommunicationMessage $message): RedirectResponse
    {
        $this->authorizeCommunications($request);
        $message->update(['trashed_at' => null]);

        return back()->with('status', 'Message restored.');
    }

    public function forceDelete(Request $request, CommunicationMessage $message): RedirectResponse
    {
        $this->authorizeCommunications($request);
        $this->deleteMessageFiles($message);
        $message->delete();

        return redirect()->route('admin.communications.trash')->with('status', 'Message permanently deleted.');
    }

    public function emptyTrash(Request $request): RedirectResponse
    {
        $this->authorizeCommunications($request);
        $trashed = CommunicationMessage::query()->trashed()->with('attachments')->get();
        foreach ($trashed as $message) {
            $this->deleteMessageFiles($message);
            $message->delete();
        }

        return back()->with('status', 'Trash emptied.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $this->authorizeCommunications($request);
        $data = $request->validate([
            'action' => ['required', Rule::in(['read', 'unread', 'star', 'unstar', 'archive', 'unarchive', 'trash', 'restore', 'delete'])],
            'message_ids' => ['required', 'array', 'min:1', 'max:200'],
            'message_ids.*' => ['integer', 'exists:communication_messages,id'],
        ]);

        $query = CommunicationMessage::query()->whereIn('id', $data['message_ids']);
        $count = count($data['message_ids']);

        match ($data['action']) {
            'read' => $query->update(['is_read' => true]),
            'unread' => $query->update(['is_read' => false]),
            'star' => $query->update(['is_starred' => true]),
            'unstar' => $query->update(['is_starred' => false]),
            'archive' => $query->update(['is_archived' => true]),
            'unarchive' => $query->update(['is_archived' => false]),
            'trash' => $query->update(['trashed_at' => now(), 'is_archived' => false]),
            'restore' => $query->update(['trashed_at' => null]),
            'delete' => $query->with('attachments')->get()->each(function (CommunicationMessage $msg): void {
                $this->deleteMessageFiles($msg);
                $msg->delete();
            }),
        };

        $labels = [
            'read' => 'marked as read',
            'unread' => 'marked as unread',
            'star' => 'starred',
            'unstar' => 'unstarred',
            'archive' => 'archived',
            'unarchive' => 'moved to inbox',
            'trash' => 'moved to trash',
            'restore' => 'restored',
            'delete' => 'permanently deleted',
        ];

        return back()->with('status', "{$count} ".Str::plural('message', $count)." {$labels[$data['action']]}.");
    }

    public function downloadAttachment(Request $request, CommunicationMessage $message, CommunicationAttachment $attachment): StreamedResponse
    {
        $this->authorizeCommunications($request);
        abort_unless($attachment->communication_message_id === $message->id, 404);
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->filename);
    }

    public function deleteAttachment(Request $request, CommunicationMessage $message, CommunicationAttachment $attachment): RedirectResponse
    {
        $this->authorizeCommunications($request);
        abort_unless($message->isDraft() && $attachment->communication_message_id === $message->id, 404);

        $isShared = CommunicationAttachment::query()
            ->where('path', $attachment->path)
            ->whereKeyNot($attachment->id)
            ->exists();

        if (! $isShared) {
            Storage::disk($attachment->disk)->delete($attachment->path);
        }

        $attachment->delete();

        return back()->with('status', 'Attachment removed.');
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
        $accountId = $request->integer('account_id') ?: $this->activeAccountId($request);
        $params = ['--limit' => 50];
        if ($accountId) {
            $params['--account'] = $accountId;
        }

        $failed = Artisan::call('communications:sync-inbox', $params) !== 0;

        return back()->with($failed ? 'error' : 'status', trim(Artisan::output()) ?: ($failed ? 'Inbox sync failed.' : 'Inbox is up to date.'));
    }

    public function runReminders(Request $request): RedirectResponse
    {
        $this->authorizeCommunications($request);
        Artisan::call('flights:send-reminders');

        return back()->with('status', trim(Artisan::output()) ?: 'Reminder check finished.');
    }

    /**
     * Resolve currently selected mailbox filter (if any active account matches).
     */
    private function activeAccountId(Request $request): ?int
    {
        if ($request->has('account')) {
            $value = $request->query('account');
            if ($value === 'all' || blank($value)) {
                session()->forget('comm_active_account_id');

                return null;
            }
            $account = MailAccount::query()->active()->find((int) $value);
            if ($account) {
                session(['comm_active_account_id' => $account->id]);

                return $account->id;
            }
        }

        $sessionId = session('comm_active_account_id');

        return $sessionId && MailAccount::query()->active()->whereKey($sessionId)->exists()
            ? (int) $sessionId
            : null;
    }

    /**
     * @param  Collection<int, MailAccount>  $mailAccounts
     * @return array{to: string, cc: string}
     */
    private function buildReplyAddresses(?CommunicationMessage $original, string $mode, Collection $mailAccounts): array
    {
        if (! $original || $mode === 'forward') {
            return ['to' => '', 'cc' => ''];
        }

        $ownEmails = $mailAccounts->pluck('email')->push(config('mail.from.address'))
            ->filter()
            ->map(static fn (string $email): string => strtolower($email))
            ->unique()
            ->all();

        $primaryTo = $original->isInbound()
            ? array_values(array_filter([(string) $original->from_email]))
            : array_values($original->to ?? []);

        if ($mode !== 'reply_all') {
            return [
                'to' => implode(', ', $primaryTo),
                'cc' => '',
            ];
        }

        $others = collect([...($original->to ?? []), ...($original->cc ?? [])])
            ->filter(static fn (mixed $addr): bool => is_string($addr) && $addr !== '')
            ->reject(static fn (string $addr): bool => in_array(strtolower($addr), $ownEmails, true))
            ->reject(static fn (string $addr): bool => in_array(strtolower($addr), array_map('strtolower', $primaryTo), true))
            ->unique()
            ->values()
            ->all();

        return [
            'to' => implode(', ', $primaryTo),
            'cc' => implode(', ', $others),
        ];
    }

    private function buildQuotedReplyHtml(CommunicationMessage $original, string $mode): string
    {
        $date = $original->effectiveDate()->format('d M Y, H:i').' IST';
        $sender = $original->from_name ? "{$original->from_name} <{$original->from_email}>" : (string) $original->from_email;

        if ($mode === 'forward') {
            $header = '<strong>---------- Forwarded message ---------</strong><br>'
                .'From: '.e($sender).'<br>'
                .'Date: '.e($date).'<br>'
                .'Subject: '.e((string) $original->subject).'<br>'
                .'To: '.e($original->recipientList());
        } else {
            $header = 'On '.e($date).', '.e($sender).' wrote:';
        }

        $inner = filled($original->body_html)
            ? Str::limit(strip_tags((string) $original->body_html, '<p><br><b><strong><i><em><u><a><ul><ol><li><table><tr><td><th>'), 8000)
            : nl2br(e($original->excerpt(2000)), false);

        return '<p><br></p><div class="jsr-quoted-reply" style="margin-top:16px;padding:10px 14px;border-left:3px solid #cbd5e1;background:#f8fafc;color:#475569;font-size:13px;">'
            .'<div style="margin-bottom:8px;color:#64748b;">'.$header.'</div>'
            .$inner
            .'</div>';
    }

    private function buildQuotedReplyText(CommunicationMessage $original, string $mode): string
    {
        $date = $original->effectiveDate()->format('d M Y, H:i').' IST';
        $sender = $original->from_name ?: $original->from_email;
        $label = $mode === 'forward' ? '---------- Forwarded message ---------' : "On {$date}, {$sender} wrote:";

        return "\n\n{$label}\n> ".str_replace("\n", "\n> ", trim($original->excerpt(2000)));
    }

    /**
     * @param  array<int, UploadedFile>|UploadedFile|null  $files
     * @param  Collection<int, CommunicationMessage>  $messages
     */
    private function storeUploadedAttachments(array|UploadedFile|null $files, Collection $messages): void
    {
        if (! $files) {
            return;
        }

        $list = $files instanceof UploadedFile ? [$files] : array_filter($files);
        foreach ($list as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $originalName = $file->getClientOriginalName() ?: 'attachment';
            $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName) ?: 'attachment';
            $path = $file->storeAs('communications/outbound/'.now()->format('Y/m'), Str::uuid().'-'.$safeName, 'local');

            if (! $path) {
                continue;
            }

            foreach ($messages as $message) {
                CommunicationAttachment::query()->create([
                    'communication_message_id' => $message->id,
                    'disk' => 'local',
                    'path' => $path,
                    'filename' => $originalName,
                    'mime_type' => $file->getClientMimeType(),
                    'size' => (int) $file->getSize(),
                    'is_inline' => false,
                ]);
            }
        }
    }

    private function deleteMessageFiles(CommunicationMessage $message): void
    {
        $message->loadMissing('attachments');
        foreach ($message->attachments as $attachment) {
            $isShared = CommunicationAttachment::query()
                ->where('path', $attachment->path)
                ->whereKeyNot($attachment->id)
                ->exists();

            if (! $isShared) {
                Storage::disk($attachment->disk)->delete($attachment->path);
            }
        }
    }

    private function htmlToPlainText(string $html): string
    {
        return trim(html_entity_decode(strip_tags(str_replace(
            ['<br>', '<br/>', '<br />', '</p>', '</li>', '</div>'],
            ["\n", "\n", "\n", "\n\n", "\n", "\n"],
            $html
        ))));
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
