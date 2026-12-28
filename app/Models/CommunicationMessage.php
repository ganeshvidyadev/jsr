<?php

namespace App\Models;

use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use Carbon\CarbonInterface;
use Database\Factories\CommunicationMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * An email received into a company mailbox or sent/drafted from the admin communication module.
 */
#[Fillable([
    'direction', 'mail_account_id', 'recipient_type', 'draft_recipient_input', 'message_uid', 'message_id',
    'thread_id', 'in_reply_to', 'references', 'from_email', 'from_name', 'to', 'cc', 'bcc', 'subject',
    'body_html', 'body_text', 'is_read', 'is_starred', 'is_archived', 'trashed_at', 'labels', 'status', 'error',
    'batch_id', 'sent_by_user_id', 'operator_id', 'customer_id', 'reply_to_id', 'communication_template_id',
    'sent_at', 'received_at',
])]
class CommunicationMessage extends Model
{
    /** @use HasFactory<CommunicationMessageFactory> */
    use HasFactory;

    /**
     * Built-in labels suggested across the mail module.
     *
     * @var array<string, string>
     */
    public const AVAILABLE_LABELS = [
        'important' => 'Important',
        'booking' => 'Booking',
        'operator' => 'Operator',
        'customer' => 'Customer',
        'vip' => 'VIP',
        'follow-up' => 'Follow-up',
        'finance' => 'Finance',
    ];

    protected function casts(): array
    {
        return [
            'direction' => MessageDirection::class,
            'status' => MessageStatus::class,
            'to' => 'array',
            'cc' => 'array',
            'bcc' => 'array',
            'references' => 'array',
            'labels' => 'array',
            'is_read' => 'boolean',
            'is_starred' => 'boolean',
            'is_archived' => 'boolean',
            'trashed_at' => 'datetime',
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
        $query->where('direction', MessageDirection::Outbound)
            ->where('status', '!=', MessageStatus::Draft);
    }

    /** @param Builder<self> $query */
    public function scopeDrafts(Builder $query): void
    {
        $query->where('status', MessageStatus::Draft)->whereNull('trashed_at');
    }

    /** @param Builder<self> $query */
    public function scopeNotTrashed(Builder $query): void
    {
        $query->whereNull('trashed_at');
    }

    /** @param Builder<self> $query */
    public function scopeTrashed(Builder $query): void
    {
        $query->whereNotNull('trashed_at');
    }

    /** @param Builder<self> $query */
    public function scopeStarred(Builder $query): void
    {
        $query->where('is_starred', true)->whereNull('trashed_at');
    }

    /** @param Builder<self> $query */
    public function scopeArchived(Builder $query): void
    {
        $query->where('is_archived', true)->whereNull('trashed_at');
    }

    /** @param Builder<self> $query */
    public function scopeForAccount(Builder $query, ?int $accountId): void
    {
        if ($accountId !== null) {
            $query->where('mail_account_id', $accountId);
        }
    }

    /** @param Builder<self> $query */
    public function scopeWithLabel(Builder $query, string $label): void
    {
        $query->whereJsonContains('labels', strtolower(trim($label)));
    }

    public function isInbound(): bool
    {
        return $this->direction === MessageDirection::Inbound;
    }

    public function isDraft(): bool
    {
        return $this->status === MessageStatus::Draft;
    }

    public function isTrashed(): bool
    {
        return $this->trashed_at !== null;
    }

    public function mailAccount(): BelongsTo
    {
        return $this->belongsTo(MailAccount::class);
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

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'reply_to_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CommunicationAttachment::class);
    }

    public function threadKey(): string
    {
        return $this->thread_id ?: ($this->message_id ?: 'msg-'.$this->id);
    }

    /**
     * Load all messages belonging to the same conversation thread, ordered oldest to newest.
     *
     * @return Collection<int, self>
     */
    public function conversationThread(): Collection
    {
        if (! $this->thread_id) {
            $ids = collect([$this->id]);
            if ($this->reply_to_id) {
                $ids->push($this->reply_to_id);
            }
            $childIds = $this->replies()->whereNull('trashed_at')->pluck('id');
            $ids = $ids->merge($childIds)->unique();

            return static::query()
                ->with(['sender', 'operator', 'customer', 'mailAccount', 'attachments'])
                ->whereIn('id', $ids)
                ->whereNull('trashed_at')
                ->where('status', '!=', MessageStatus::Draft)
                ->orderByRaw('COALESCE(received_at, sent_at, created_at) ASC')
                ->orderBy('id')
                ->get();
        }

        return static::query()
            ->with(['sender', 'operator', 'customer', 'mailAccount', 'attachments'])
            ->where('thread_id', $this->thread_id)
            ->whereNull('trashed_at')
            ->where('status', '!=', MessageStatus::Draft)
            ->orderByRaw('COALESCE(received_at, sent_at, created_at) ASC')
            ->orderBy('id')
            ->get();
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

    public function effectiveDate(): CarbonInterface
    {
        return $this->received_at ?? $this->sent_at ?? $this->created_at;
    }

    /**
     * Return badge styling class for a label name.
     */
    public static function labelBadgeClass(string $label): string
    {
        return match (strtolower($label)) {
            'important', 'vip' => 'badge-danger',
            'booking' => 'badge-primary',
            'operator' => 'badge-info',
            'customer' => 'badge-success',
            'follow-up' => 'badge-warning',
            default => 'badge-neutral',
        };
    }

    /**
     * @return list<string>
     */
    public static function resolveActiveLabels(): array
    {
        return array_keys(self::AVAILABLE_LABELS);
    }
}
