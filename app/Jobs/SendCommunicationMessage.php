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
 * Delivers one outbound communication and records whether it was sent or failed.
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
        if ($this->communication->status === MessageStatus::Sent) {
            return;
        }

        Mail::to($this->communication->to)
            ->cc($this->communication->cc ?? [])
            ->send(new CommunicationMail($this->communication));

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
