<?php

namespace App\Models;

use Database\Factories\MailAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A configurable company email account (e.g. info@jsraviation.co.in, bookings@jsraviation.co.in).
 */
#[Fillable([
    'label', 'email', 'from_name',
    'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_password',
    'imap_host', 'imap_port', 'imap_encryption', 'imap_validate_cert', 'imap_username', 'imap_password',
    'signature_html', 'is_default', 'is_active', 'last_synced_at', 'last_sync_error',
])]
class MailAccount extends Model
{
    /** @use HasFactory<MailAccountFactory> */
    use HasFactory;

    protected $hidden = [
        'smtp_password',
        'imap_password',
    ];

    protected function casts(): array
    {
        return [
            'smtp_port' => 'integer',
            'smtp_password' => 'encrypted',
            'imap_port' => 'integer',
            'imap_validate_cert' => 'boolean',
            'imap_password' => 'encrypted',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    /** @param Builder<self> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CommunicationMessage::class);
    }

    public function displayName(): string
    {
        return $this->from_name ?: config('mail.from.name', 'JSR Aviation');
    }

    public function hasCustomSmtp(): bool
    {
        return filled($this->smtp_host);
    }

    public function hasImapCredentials(): bool
    {
        $host = $this->imap_host ?: config('imap.accounts.'.config('imap.default').'.host');
        $password = $this->imap_password ?: null;

        if (filled($this->imap_host)) {
            return $this->imap_host !== 'localhost' && filled($password);
        }

        $defaultAccount = config('imap.accounts.'.config('imap.default'), []);

        return filled($host) && $host !== 'localhost' && filled($defaultAccount['password'] ?? null);
    }

    public function hasOwnImap(): bool
    {
        return filled($this->imap_host) && filled($this->imap_username) && filled($this->imap_password);
    }

    public static function defaultAccount(): ?self
    {
        return static::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }
}
