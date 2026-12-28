<?php

namespace App\Services\Mailbox;

use App\Models\MailAccount;
use Webklex\IMAP\Facades\Client;
use Webklex\PHPIMAP\Address;
use Webklex\PHPIMAP\Attachment;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Message;

/**
 * Mailbox client backed by IMAP accounts configured in config/imap.php or the mail_accounts table.
 */
class ImapMailboxClient implements MailboxClient
{
    public function fetch(int $limit): iterable
    {
        $accountName = config('imap.default');
        $account = config('imap.accounts.'.$accountName, []);
        if (blank($account['host'] ?? null) || $account['host'] === 'localhost' || blank($account['password'] ?? null)) {
            throw MailboxNotConfiguredException::missingCredentials();
        }

        $client = Client::account($accountName);

        return $this->fetchFromClient($client, $limit);
    }

    /**
     * Fetch messages for a specific MailAccount record (using its own IMAP credentials or falling back to .env defaults).
     *
     * @return iterable<int, array<string, mixed>>
     */
    public function fetchForAccount(MailAccount $mailAccount, int $limit): iterable
    {
        $defaultConfig = config('imap.accounts.'.config('imap.default'), []);
        $host = $mailAccount->imap_host ?: ($defaultConfig['host'] ?? null);
        $password = $mailAccount->imap_password ?: null;
        $username = $mailAccount->imap_username ?: $mailAccount->email;

        if (! $mailAccount->hasOwnImap() && blank($password)) {
            if (blank($host) || $host === 'localhost' || blank($defaultConfig['password'] ?? null)) {
                throw MailboxNotConfiguredException::missingCredentials();
            }
            $password = $defaultConfig['password'];
            $username = $mailAccount->imap_username ?: ($defaultConfig['username'] ?? $mailAccount->email);
        }

        if (blank($host) || $host === 'localhost' || blank($password)) {
            throw new MailboxNotConfiguredException("IMAP credentials are not configured for {$mailAccount->email}.");
        }

        $manager = new ClientManager(config('imap', []));
        $client = $manager->make([
            'host' => $host,
            'port' => $mailAccount->imap_port ?: ($defaultConfig['port'] ?? 993),
            'protocol' => $defaultConfig['protocol'] ?? 'imap',
            'encryption' => $mailAccount->imap_encryption ?: ($defaultConfig['encryption'] ?? 'ssl'),
            'validate_cert' => $mailAccount->imap_validate_cert ?? ($defaultConfig['validate_cert'] ?? true),
            'username' => $username,
            'password' => $password,
            'timeout' => 30,
        ]);

        return $this->fetchFromClient($client, $limit);
    }

    /**
     * @param  mixed  $client
     * @return iterable<int, array<string, mixed>>
     */
    private function fetchFromClient($client, int $limit): iterable
    {
        $client->connect();

        try {
            $messages = $client->getFolder('INBOX')
                ->query()
                ->since(now()->subDays(30))
                ->leaveUnread()
                ->setFetchOrder('desc')
                ->limit($limit)
                ->get();

            /** @var Message $message */
            foreach ($messages as $message) {
                $from = $message->getFrom()->first();
                $inReplyTo = $message->getInReplyTo()->first();
                $references = array_values(array_filter(array_map(
                    static fn (mixed $ref): string => '<'.trim((string) $ref, '<> ').'>',
                    $message->getReferences()->all()
                )));

                $attachments = [];
                foreach ($message->getAttachments() as $attachment) {
                    /** @var Attachment $attachment */
                    $attachments[] = [
                        'filename' => (string) ($attachment->getName() ?: 'attachment'),
                        'mime_type' => $attachment->getMimeType() ?: null,
                        'size' => (int) ($attachment->getSize() ?: strlen((string) $attachment->getContent())),
                        'content' => (string) $attachment->getContent(),
                        'content_id' => $attachment->getId() ?: null,
                        'is_inline' => strtolower((string) $attachment->getDisposition()) === 'inline',
                    ];
                }

                yield [
                    'uid' => (string) $message->getUid(),
                    'message_id' => $message->getMessageId()->first() ? '<'.trim((string) $message->getMessageId()->first(), '<>').'>' : null,
                    'in_reply_to' => $inReplyTo ? '<'.trim((string) $inReplyTo, '<> ').'>' : null,
                    'references' => $references,
                    'from_email' => $from?->mail,
                    'from_name' => $from?->personal ?: null,
                    'to' => $this->addresses($message->getTo()->all()),
                    'cc' => $this->addresses($message->getCc()->all()),
                    'subject' => (string) $message->getSubject()->first(),
                    'body_html' => $message->hasHTMLBody() ? $message->getHTMLBody() : null,
                    'body_text' => $message->hasTextBody() ? $message->getTextBody() : null,
                    'received_at' => $message->getDate()->first()?->toDate(),
                    'attachments' => $attachments,
                ];
            }
        } finally {
            $client->disconnect();
        }
    }

    /**
     * @param  array<int, Address>  $addresses
     * @return list<string>
     */
    private function addresses(array $addresses): array
    {
        return array_values(array_filter(array_map(fn (Address $address): ?string => $address->mail ?: null, $addresses)));
    }
}
