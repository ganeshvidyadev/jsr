<?php

namespace App\Mail;

use App\Models\PackageBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerPackageBookingApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly PackageBooking $booking,
        public readonly string $paymentUrl
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Approved: Helicopter Booking '.$this->booking->booking_number.' - Complete Payment',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.customer-package-approved',
        );
    }
}
