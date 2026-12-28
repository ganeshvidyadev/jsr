<?php

namespace App\Console\Commands;

use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Models\CommunicationAttachment;
use App\Models\CommunicationMessage;
use App\Models\Customer;
use App\Models\MailAccount;
use App\Models\Operator;
use App\Services\Mailbox\ImapMailboxClient;
use App\Services\Mailbox\MailboxClient;
use App\Services\Mailbox\MailboxNotConfiguredException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

#[Signature('communications:sync-inbox {--limit=100} {--account=}')]
#[Description('Import new emails from the company IMAP mailbox(es) into the admin inbox')]
class SyncCommunicationInbox extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(MailboxClient $mailbox): int
    {
        $limit = max(1, min(500, (int) $this->option('limit')));
        $accountOption = $this->option('account');

        if ($accountOption) {
            $account = MailAccount::query()->find($accountOption);
            if (! $account) {
                $this->error('Mail account not found.');

                return self::FAILURE;
            }

            return $this->syncAccount($mailbox, $account, $limit);
        }

        $accounts = MailAccount::query()->active()->get()->filter(fn (MailAccount $a): bool => $a->hasOwnImap());
        if ($accounts->isNotEmpty() && $mailbox instanceof ImapMailboxClient) {
            $totalImported = 0;
            $errors = [];

            foreach ($accounts as $account) {
                try {
                    $count = $this->importIterable($mailbox->fetchForAccount($account, $limit), $account);
                    $account->update(['last_synced_at' => now(), 'last_sync_error' => null]);
                    $totalImported += $count;
                } catch (Throwable $exception) {
                    report($exception);
                    $account->update(['last_sync_error' => str($exception->getMessage())->limit(500)->toString()]);
                    $errors[] = "{$account->email}: {$exception->getMessage()}";
                }
            }

            if ($errors !== []) {
                $this->error('Inbox sync had errors: '.implode(' | ', $errors));

                return self::FAILURE;
            }

            $this->info("Imported {$totalImported} new emails.");

            return self::SUCCESS;
        }

        $defaultAccount = MailAccount::defaultAccount();

        try {
            $imported = $this->importIterable($mailbox->fetch($limit), $defaultAccount);
            if ($defaultAccount) {
                $defaultAccount->update(['last_synced_at' => now(), 'last_sync_error' => null]);
            }
        } catch (MailboxNotConfiguredException $exception) {
            $this->warn($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            report($exception);
            if ($defaultAccount) {
                $defaultAccount->update(['last_sync_error' => str($exception->getMessage())->limit(500)->toString()]);
            }
            $this->error('Inbox sync failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Imported {$imported} new emails.");

        return self::SUCCESS;
    }

    private function syncAccount(MailboxClient $mailbox, MailAccount $account, int $limit): int
    {
        try {
            $iterable = $mailbox instanceof ImapMailboxClient
                ? $mailbox->fetchForAccount($account, $limit)
                : $mailbox->fetch($limit);

            $imported = $this->importIterable($iterable, $account);
            $account->update(['last_synced_at' => now(), 'last_sync_error' => null]);
        } catch (MailboxNotConfiguredException $exception) {
            $account->update(['last_sync_error' => str($exception->getMessage())->limit(500)->toString()]);
            $this->warn($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            report($exception);
            $account->update(['last_sync_error' => str($exception->getMessage())->limit(500)->toString()]);
            $this->error("Inbox sync failed for {$account->email}: ".$exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Imported {$imported} new emails for {$account->email}.");

        return self::SUCCESS;
    }

    /**
     * @param  iterable<int, array<string, mixed>>  $messages
     */
    private function importIterable(iterable $messages, ?MailAccount $account): int
    {
        $imported = 0;

        foreach ($messages as $mail) {
            $messageId = ($mail['message_id'] ?? null) ?: '<uid-'.$mail['uid'].'@'.($account?->email ?: config('imap.default')).'>';
            if (CommunicationMessage::query()->where('message_id', $messageId)->exists()) {
                continue;
            }

            $inReplyTo = $mail['in_reply_to'] ?? null;
            $references = $mail['references'] ?? [];
            $threadId = $this->resolveThreadId($messageId, $inReplyTo, $references);
            $parentId = $inReplyTo
                ? CommunicationMessage::query()->where('message_id', $inReplyTo)->value('id')
                : null;

            $matchedAccountId = $account?->id ?? $this->guessAccountFromRecipients($mail['to'] ?? [], $mail['cc'] ?? []);

            $record = CommunicationMessage::query()->create([
                'direction' => MessageDirection::Inbound,
                'mail_account_id' => $matchedAccountId,
                'message_uid' => $mail['uid'],
                'message_id' => $messageId,
                'thread_id' => $threadId,
                'in_reply_to' => $inReplyTo,
                'references' => $references ?: null,
                'from_email' => $mail['from_email'],
                'from_name' => $mail['from_name'],
                'to' => $mail['to'],
                'cc' => $mail['cc'],
                'subject' => $mail['subject'] ?: '(no subject)',
                'body_html' => $mail['body_html'],
                'body_text' => $mail['body_text'],
                'is_read' => false,
                'status' => MessageStatus::Received,
                'operator_id' => $mail['from_email'] ? Operator::query()->where('email', $mail['from_email'])->value('id') : null,
                'customer_id' => $mail['from_email'] ? Customer::query()->where('email', $mail['from_email'])->value('id') : null,
                'reply_to_id' => $parentId,
                'received_at' => $mail['received_at']
                    ? Carbon::instance($mail['received_at'])->setTimezone(config('app.timezone'))
                    : now(),
            ]);

            foreach ($mail['attachments'] ?? [] as $attachment) {
                $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) ($attachment['filename'] ?? 'attachment')) ?: 'attachment';
                $storagePath = 'communications/inbound/'.$record->id.'/'.Str::uuid().'-'.$safeName;
                Storage::disk('local')->put($storagePath, (string) ($attachment['content'] ?? ''));

                CommunicationAttachment::query()->create([
                    'communication_message_id' => $record->id,
                    'disk' => 'local',
                    'path' => $storagePath,
                    'filename' => (string) ($attachment['filename'] ?? $safeName),
                    'mime_type' => $attachment['mime_type'] ?? null,
                    'size' => (int) ($attachment['size'] ?? strlen((string) ($attachment['content'] ?? ''))),
                    'content_id' => $attachment['content_id'] ?? null,
                    'is_inline' => (bool) ($attachment['is_inline'] ?? false),
                ]);
            }

            $imported++;
        }

        return $imported;
    }

    /**
     * @param  list<string>  $references
     */
    private function resolveThreadId(string $messageId, ?string $inReplyTo, array $references): string
    {
        $lookupIds = array_values(array_filter([$inReplyTo, ...$references]));
        if ($lookupIds !== []) {
            $existing = CommunicationMessage::query()
                ->whereIn('message_id', $lookupIds)
                ->orderBy('id')
                ->first(['message_id', 'thread_id']);

            if ($existing) {
                return $existing->thread_id ?: (string) $existing->message_id;
            }

            return $references[0] ?? (string) $inReplyTo;
        }

        return $messageId;
    }

    /**
     * @param  list<string>  $to
     * @param  list<string>  $cc
     */
    private function guessAccountFromRecipients(array $to, array $cc): ?int
    {
        $addresses = array_map('strtolower', [...$to, ...$cc]);
        if ($addresses === []) {
            return null;
        }

        return MailAccount::query()->active()->get()
            ->first(fn (MailAccount $account): bool => in_array(strtolower($account->email), $addresses, true))
            ?->id;
    }
}
