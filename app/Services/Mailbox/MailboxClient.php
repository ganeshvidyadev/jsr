<?php

namespace App\Services\Mailbox;

/**
 * Reads messages from the shared company mailbox.
 *
 * @phpstan-type FetchedMessage array{uid:string,message_id:?string,from_email:?string,from_name:?string,to:list<string>,cc:list<string>,subject:?string,body_html:?string,body_text:?string,received_at:\DateTimeInterface|null}
 */
interface MailboxClient
{
    /**
     * Fetch the newest messages from the inbox folder.
     *
     * @return iterable<int, FetchedMessage>
     */
    public function fetch(int $limit): iterable;
}
