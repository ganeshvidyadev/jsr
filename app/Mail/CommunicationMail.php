<?php

namespace App\Mail;

use App\Models\CommunicationMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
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
        return new Envelope(subject: (string) $this->communication->subject);
    }

    public function headers(): Headers
    {
        $original = $this->communication->replyTo?->message_id;

        return new Headers(
            messageId: $this->communication->message_id ? trim($this->communication->message_id, '<>') : null,
            references: $original ? [trim($original, '<>')] : [],
            text: $original ? ['In-Reply-To' => $original] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.communication', text: 'emails.communication-text');
    }
}
