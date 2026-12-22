<?php

namespace App\Console\Commands;

use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Models\CommunicationMessage;
use App\Models\Operator;
use App\Services\Mailbox\MailboxClient;
use App\Services\Mailbox\MailboxNotConfiguredException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

#[Signature('communications:sync-inbox {--limit=100}')]
#[Description('Import new emails from the company IMAP mailbox into the admin inbox')]
class SyncCommunicationInbox extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(MailboxClient $mailbox): int
    {
        $imported = 0;

        try {
            foreach ($mailbox->fetch(max(1, min(500, (int) $this->option('limit')))) as $mail) {
                $messageId = $mail['message_id'] ?: '<uid-'.$mail['uid'].'@'.config('imap.default').'>';
                if (CommunicationMessage::query()->where('message_id', $messageId)->exists()) {
                    continue;
                }

                CommunicationMessage::query()->create([
                    'direction' => MessageDirection::Inbound,
                    'message_uid' => $mail['uid'],
                    'message_id' => $messageId,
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
                    'received_at' => $mail['received_at']
                        ? Carbon::instance($mail['received_at'])->setTimezone(config('app.timezone'))
                        : now(),
                ]);
                $imported++;
            }
        } catch (MailboxNotConfiguredException $exception) {
            $this->warn($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Inbox sync failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Imported {$imported} new emails.");

        return self::SUCCESS;
    }
}
