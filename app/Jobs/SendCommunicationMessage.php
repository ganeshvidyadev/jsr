<?php

namespace App\Jobs;

use App\Enums\MessageStatus;
use App\Mail\CommunicationMail;
use App\Models\CommunicationMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Delivers one outbound communication (using the selected MailAccount SMTP when configured)
 * and records whether it was sent or failed.
 */
class SendCommunicationMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public CommunicationMessage $communication) {}

    public function handle(): void
    {
        $this->communication->loadMissing(['mailAccount', 'attachments', 'replyTo']);

        if ($this->communication->status === MessageStatus::Sent || $this->communication->status === MessageStatus::Draft) {
            return;
        }

        $account = $this->communication->mailAccount;
        $pending = ($account && $account->hasCustomSmtp())
            ? Mail::build([
                'transport' => 'smtp',
                'host' => $account->smtp_host,
                'port' => $account->smtp_port ?: 465,
                'scheme' => $account->smtp_encryption === 'ssl' ? 'smtps' : ($account->smtp_encryption === 'tls' ? 'smtp' : null),
                'username' => $account->smtp_username ?: $account->email,
                'password' => $account->smtp_password ?: config('mail.mailers.smtp.password'),
                'verify_peer' => config('mail.mailers.smtp.verify_peer', true),
                'local_domain' => config('mail.mailers.smtp.local_domain'),
            ])->to($this->communication->to)
            : Mail::to($this->communication->to);

        if (! empty($this->communication->cc)) {
            $pending->cc($this->communication->cc);
        }

        if (! empty($this->communication->bcc)) {
            $pending->bcc($this->communication->bcc);
        }

        $pending->send(new CommunicationMail($this->communication));

        $this->communication->update(['status' => MessageStatus::Sent, 'error' => null, 'sent_at' => now()]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->communication->update([
            'status' => MessageStatus::Failed,
            'error' => str((string) $exception?->getMessage())->limit(1000)->toString(),
        ]);
    }
}
