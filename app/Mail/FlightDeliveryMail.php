<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FlightDeliveryMail extends Mailable
{
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $mailData
     */
    public function __construct(
        public readonly string $recipientEmail,
        public readonly string $mailSubject,
        public readonly array $mailData,
        public readonly ?string $pdfData = null,
        public readonly ?string $pdfFilename = null,
    ) {
        $this->to($this->recipientEmail);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->mailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'public.flights.email',
            with: $this->mailData,
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        if ($this->pdfData === null || $this->pdfFilename === null) {
            return [];
        }

        return [
            Attachment::fromData(fn (): string => $this->pdfData, $this->pdfFilename)
                ->withMime('application/pdf'),
        ];
    }
}
