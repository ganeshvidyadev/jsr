<?php

namespace App\Mail;

use App\Enums\BookingMailEvent;
use App\Models\JsrBooking;
use App\Services\CommunicationTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VendorPackageBookingRequestedMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @var array{subject: string, body_html: string, body_text: string}|null */
    private ?array $renderedTemplate = null;

    public function __construct(
        public readonly JsrBooking $booking
    ) {}

    public function envelope(): Envelope
    {
        $template = $this->resolveTemplate();

        return new Envelope(
            subject: $template['subject'] ?? ('New Booking Request: '.$this->booking->booking_number.' - '.($this->booking->package->name ?? 'Helicopter Package')),
        );
    }

    public function content(): Content
    {
        $template = $this->resolveTemplate();
        if ($template !== null) {
            return new Content(
                view: 'emails.templated-booking',
                with: [
                    'booking' => $this->booking,
                    'bodyHtml' => $template['body_html'],
                ],
            );
        }

        return new Content(
            view: 'emails.vendor-package-requested',
        );
    }

    /**
     * @return array{subject: string, body_html: string, body_text: string}|null
     */
    private function resolveTemplate(): ?array
    {
        if ($this->renderedTemplate !== null) {
            return $this->renderedTemplate;
        }

        $rendered = app(CommunicationTemplateService::class)->renderSystemEvent(
            BookingMailEvent::BookingRequestOperator,
            $this->booking,
            ['action_url' => route('admin.package-bookings.show', $this->booking)]
        );

        return $this->renderedTemplate = $rendered ? [
            'subject' => $rendered['subject'],
            'body_html' => $rendered['body_html'],
            'body_text' => $rendered['body_text'],
        ] : null;
    }
}
