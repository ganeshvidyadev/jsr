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

class CustomerPackageBookingApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @var array{subject: string, body_html: string, body_text: string}|null */
    private ?array $renderedTemplate = null;

    public function __construct(
        public readonly JsrBooking $booking,
        public readonly string $paymentUrl
    ) {}

    public function envelope(): Envelope
    {
        $template = $this->resolveTemplate();

        return new Envelope(
            subject: $template['subject'] ?? ('Approved: Helicopter Booking '.$this->booking->booking_number.' - Complete Payment'),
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
            view: 'emails.customer-package-approved',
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
            BookingMailEvent::QuotationApprovedContinue,
            $this->booking,
            [
                'action_url' => $this->paymentUrl,
                'continue_booking_url' => $this->paymentUrl,
                'payment_url' => $this->paymentUrl,
            ]
        );

        return $this->renderedTemplate = $rendered ? [
            'subject' => $rendered['subject'],
            'body_html' => $rendered['body_html'],
            'body_text' => $rendered['body_text'],
        ] : null;
    }
}
