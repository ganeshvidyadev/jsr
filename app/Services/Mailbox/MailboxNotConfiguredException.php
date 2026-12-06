<?php

namespace App\Services\Mailbox;

use RuntimeException;

/**
 * Raised when the IMAP credentials have not been set in the environment.
 */
class MailboxNotConfiguredException extends RuntimeException
{
    public static function missingCredentials(): self
    {
        return new self('The company mailbox is not connected yet. Set IMAP_HOST, IMAP_USERNAME and IMAP_PASSWORD in .env.');
    }
}
