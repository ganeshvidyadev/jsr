<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommunicationMessageRequest;
use App\Jobs\SendCommunicationMessage;
use App\Models\CommunicationMessage;
use App\Models\Operator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Admin email centre: synced inbox, sent mail with delivery status, and compose (single or bulk to operators).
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

        $messages = CommunicationMessage::query()->outbound()->with('sender', 'operator')
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['batch'] ?? null, fn (Builder $query, string $batch) => $query->where('batch_id', $batch))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $this->search($query, $search, ['to', 'subject']))
            ->latest('id')
            ->paginate(25)->withQueryString();

        return view('admin.communications.sent', ['messages' => $messages]);
    }

    public function create(Request $request): View
    {
        $this->authorizeCommunications($request);
        $original = $request->integer('reply_to') ? CommunicationMessage::query()->findOrFail($request->integer('reply_to')) : null;

        return view('admin.communications.create', [
            'original' => $original,
            'operatorRecipientCount' => $this->operatorRecipients()->count(),
            'prefill' => [
                'recipient_type' => $original ? StoreCommunicationMessageRequest::RecipientCustom : $request->query('to', StoreCommunicationMessageRequest::RecipientCustom),
                'recipients' => $original ? (string) $original->from_email : '',
                'subject' => $original ? (Str::startsWith((string) $original->subject, 'Re:') ? $original->subject : 'Re: '.$original->subject) : '',
                'body' => $original ? "\n\n----- On ".$original->received_at?->format('d M Y, H:i').', '.($original->from_name ?: $original->from_email)." wrote -----\n> ".str_replace("\n", "\n> ", trim($original->excerpt(2000))) : '',
            ],
        ]);
    }

    public function store(StoreCommunicationMessageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $isBulk = $data['recipient_type'] === StoreCommunicationMessageRequest::RecipientOperators;
        $recipients = $isBulk
            ? $this->operatorRecipients()->get(['id', 'email'])->map(fn (Operator $operator): array => ['email' => $operator->email, 'operator_id' => $operator->id])
            : collect($data['recipient_emails'])->map(fn (string $email): array => ['email' => $email, 'operator_id' => Operator::query()->where('email', $email)->value('id')]);

        if ($recipients->isEmpty()) {
            return back()->withInput()->withErrors(['recipient_type' => 'No helicopter operator has an email address yet.']);
        }

        $batchId = $recipients->count() > 1 ? (string) Str::uuid() : null;
        $bodyHtml = nl2br(e($data['body']), false);
        $domain = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'jsr.local';

        $messages = DB::transaction(fn () => $recipients->map(fn (array $recipient): CommunicationMessage => CommunicationMessage::query()->create([
            'direction' => MessageDirection::Outbound,
            'message_id' => '<'.Str::uuid().'@'.$domain.'>',
            'from_email' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
            'to' => [$recipient['email']],
            'cc' => $data['cc_emails'] ?? [],
            'subject' => $data['subject'],
            'body_text' => $data['body'],
            'body_html' => $bodyHtml,
            'is_read' => true,
            'status' => MessageStatus::Queued,
            'batch_id' => $batchId,
            'sent_by_user_id' => $request->user()->id,
            'operator_id' => $recipient['operator_id'],
            'reply_to_id' => $data['reply_to_id'] ?? null,
        ])));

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

        return view('admin.communications.show', ['message' => $message->load('sender', 'operator', 'replyTo')]);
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

    /**
     * @return Builder<Operator>
     */
    private function operatorRecipients(): Builder
    {
        return Operator::query()->whereNotNull('email')->where('email', '!=', '');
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
