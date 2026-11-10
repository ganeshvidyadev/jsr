<?php

namespace App\Mail;

use App\Models\PackageBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VendorPackageBookingRequestedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly PackageBooking $booking
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New Booking Request: '.$this->booking->booking_number.' - '.($this->booking->package->name ?? 'Helicopter Package'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.vendor-package-requested',
        );
    }
}
