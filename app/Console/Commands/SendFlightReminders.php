<?php

namespace App\Console\Commands;

use App\Enums\BookingMailEvent;
use App\Enums\FlightStatus;
use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Mail\TemplatedBookingMail;
use App\Models\CommunicationMessage;
use App\Models\JsrBooking;
use App\Services\CommunicationTemplateService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

#[Signature('flights:send-reminders')]
#[Description('Send 24-hour and 2-hour pre-departure reminder emails to confirmed customers')]
class SendFlightReminders extends Command
{
    public function handle(CommunicationTemplateService $templates): int
    {
        $now = now();
        $eligibleStatuses = [
            FlightStatus::OperationalConfirmationPending->value,
            FlightStatus::BookingConfirmed->value,
            FlightStatus::FlightDispatched->value,
        ];

        $sent24h = $this->processWindow(
            $templates,
            BookingMailEvent::FlightReminder24h,
            'reminder_24h_sent_at',
            $now->copy()->addHours(2),
            $now->copy()->addHours(24),
            $eligibleStatuses
        );

        $sent2h = $this->processWindow(
            $templates,
            BookingMailEvent::FlightReminder2h,
            'reminder_2h_sent_at',
            $now->copy(),
            $now->copy()->addHours(2),
            $eligibleStatuses
        );

        $this->info("Sent {$sent24h} 24-hour reminders and {$sent2h} 2-hour reminders.");

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $eligibleStatuses
     */
    private function processWindow(
        CommunicationTemplateService $templates,
        BookingMailEvent $event,
        string $timestampColumn,
        mixed $from,
        mixed $to,
        array $eligibleStatuses,
    ): int {
        $bookings = JsrBooking::query()
            ->whereIn('status', $eligibleStatuses)
            ->whereNull($timestampColumn)
            ->where('departure_at', '>', $from)
            ->where('departure_at', '<=', $to)
            ->whereNotNull('email')
            ->get();

        $sent = 0;

        foreach ($bookings as $booking) {
            $rendered = $templates->renderSystemEvent($event, $booking);
            if (! $rendered) {
                continue;
            }

            try {
                Mail::to($booking->email)->send(new TemplatedBookingMail(
                    $booking,
                    $rendered['subject'],
                    $rendered['body_html']
                ));

                $booking->update([$timestampColumn => now()]);

                CommunicationMessage::query()->create([
                    'direction' => MessageDirection::Outbound,
                    'recipient_type' => 'customer',
                    'message_id' => '<'.Str::uuid().'@jsr.local>',
                    'from_email' => config('mail.from.address'),
                    'from_name' => config('mail.from.name'),
                    'to' => [$booking->email],
                    'cc' => [],
                    'subject' => $rendered['subject'],
                    'body_html' => $rendered['body_html'],
                    'body_text' => $rendered['body_text'],
                    'is_read' => true,
                    'status' => MessageStatus::Sent,
                    'sent_at' => now(),
                    'communication_template_id' => $rendered['template']->id,
                ]);

                $sent++;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $sent;
    }
}
