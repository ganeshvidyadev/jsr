<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpLoginMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $otp,
        public readonly string $email
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your JSR Aviation Login OTP: '.$this->otp,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp-login',
        );
    }
}
