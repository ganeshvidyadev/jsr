<?php

namespace App\Services\Mailbox;

use Webklex\IMAP\Facades\Client;
use Webklex\PHPIMAP\Address;
use Webklex\PHPIMAP\Message;

/**
 * Mailbox client backed by the IMAP account configured in config/imap.php.
 */
class ImapMailboxClient implements MailboxClient
{
    public function fetch(int $limit): iterable
    {
        $account = config('imap.accounts.'.config('imap.default'), []);
        if (blank($account['host'] ?? null) || $account['host'] === 'localhost' || blank($account['password'] ?? null)) {
            throw MailboxNotConfiguredException::missingCredentials();
        }

        $client = Client::account(config('imap.default'));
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

                yield [
                    'uid' => (string) $message->getUid(),
                    'message_id' => $message->getMessageId()->first() ? '<'.trim((string) $message->getMessageId()->first(), '<>').'>' : null,
                    'from_email' => $from?->mail,
                    'from_name' => $from?->personal ?: null,
                    'to' => $this->addresses($message->getTo()->all()),
                    'cc' => $this->addresses($message->getCc()->all()),
                    'subject' => (string) $message->getSubject()->first(),
                    'body_html' => $message->hasHTMLBody() ? $message->getHTMLBody() : null,
                    'body_text' => $message->hasTextBody() ? $message->getTextBody() : null,
                    'received_at' => $message->getDate()->first()?->toDate(),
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
