<?php

namespace App\Mail;

use App\Models\JsrBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TemplatedBookingMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly JsrBooking $booking,
        public readonly string $mailSubject,
        public readonly string $bodyHtml,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.templated-booking',
        );
    }
}
