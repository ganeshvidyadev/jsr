<?php

namespace App\Mail;

use App\Models\CommunicationAttachment;
use App\Models\CommunicationMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class CommunicationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly CommunicationMessage $communication) {}

    public function envelope(): Envelope
    {
        $fromEmail = $this->communication->from_email ?: config('mail.from.address');
        $fromName = $this->communication->from_name ?: config('mail.from.name');

        return new Envelope(
            from: $fromEmail ? new Address($fromEmail, (string) $fromName) : null,
            replyTo: $fromEmail ? [new Address($fromEmail, (string) $fromName)] : [],
            subject: (string) $this->communication->subject,
        );
    }

    public function headers(): Headers
    {
        $inReplyTo = $this->communication->in_reply_to ?: $this->communication->replyTo?->message_id;
        $rawRefs = $this->communication->references ?? [];

        if ($inReplyTo && ! in_array($inReplyTo, $rawRefs, true)) {
            $rawRefs[] = $inReplyTo;
        }

        $references = array_values(array_unique(array_filter(array_map(
            static fn (string $ref): string => trim($ref, '<>'),
            $rawRefs
        ))));

        return new Headers(
            messageId: $this->communication->message_id ? trim($this->communication->message_id, '<>') : null,
            references: $references,
            text: $inReplyTo ? ['In-Reply-To' => $inReplyTo] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.communication', text: 'emails.communication-text');
    }

    /**
     * Attach stored files from private disk to the outbound email.
     *
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        $this->communication->loadMissing('attachments');

        return $this->communication->attachments
            ->map(function (CommunicationAttachment $file): Attachment {
                $attachment = Attachment::fromStorageDisk($file->disk, $file->path)
                    ->as($file->filename);

                if ($file->mime_type) {
                    $attachment = $attachment->withMime($file->mime_type);
                }

                return $attachment;
            })
            ->values()
            ->all();
    }
}
