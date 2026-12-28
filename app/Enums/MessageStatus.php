<?php

namespace App\Enums;

enum MessageStatus: string
{
    case Received = 'received';
    case Draft = 'draft';
    case Queued = 'queued';
    case Sent = 'sent';
    case Failed = 'failed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Sent, self::Received => 'badge-success',
            self::Draft => 'badge-neutral',
            self::Queued => 'badge-warning',
            self::Failed => 'badge-danger',
        };
    }
}
