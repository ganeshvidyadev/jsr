<?php

namespace App\Models;

use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use Database\Factories\CommunicationMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An email received into the shared mailbox or sent from the admin communication module.
 */
#[Fillable([
    'direction', 'recipient_type', 'message_uid', 'message_id', 'from_email', 'from_name', 'to', 'cc', 'subject',
    'body_html', 'body_text', 'is_read', 'status', 'error', 'batch_id', 'sent_by_user_id',
    'operator_id', 'customer_id', 'reply_to_id', 'communication_template_id', 'sent_at', 'received_at',
])]
class CommunicationMessage extends Model
{
    /** @use HasFactory<CommunicationMessageFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'direction' => MessageDirection::class,
            'status' => MessageStatus::class,
            'to' => 'array',
            'cc' => 'array',
            'is_read' => 'boolean',
            'sent_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    /** @param Builder<self> $query */
    public function scopeInbound(Builder $query): void
    {
        $query->where('direction', MessageDirection::Inbound);
    }

    /** @param Builder<self> $query */
    public function scopeOutbound(Builder $query): void
    {
        $query->where('direction', MessageDirection::Outbound);
    }

    public function isInbound(): bool
    {
        return $this->direction === MessageDirection::Inbound;
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by_user_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(CommunicationTemplate::class, 'communication_template_id');
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    public function recipientList(): string
    {
        return implode(', ', $this->to ?? []);
    }

    public function excerpt(int $length = 110): string
    {
        $text = $this->body_text ?: strip_tags((string) $this->body_html);

        return str((string) preg_replace('/\s+/', ' ', $text))->trim()->limit($length)->toString();
    }
}
