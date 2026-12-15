<?php

namespace App\Services;

use App\Enums\BookingMailEvent;
use App\Enums\UserRole;
use App\Mail\FlightDeliveryMail;
use App\Models\FlightAssignment;
use App\Models\JsrBooking;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use stdClass;
use Throwable;

class FlightDeliveryService
{
    public function __construct(
        private readonly ?CommunicationTemplateService $templates = null
    ) {}

    public function customer(
        JsrBooking $quotation,
        string $subject,
        string $message,
        string $key,
        ?BookingMailEvent $event = null,
        bool $attachInvoice = false,
    ): ?int {
        return $this->enqueue($quotation, $quotation->email, 'customer', $subject, $message, $key, event: $event, attachInvoice: $attachInvoice);
    }

    /**
     * @param  array<string, string|int|float|null>  $extraOverrides
     */
    public function operator(
        JsrBooking $quotation,
        FlightAssignment $assignment,
        string $subject,
        string $message,
        string $key,
        ?BookingMailEvent $event = null,
        array $extraOverrides = [],
    ): ?int {
        return $this->enqueue($quotation, $assignment->operator->email, 'operator', $subject, $message, $key, $assignment->id, $event, [
            'operator_name' => $assignment->operator->company_name,
            'action_url' => $assignment->reviewUrl(),
            ...$extraOverrides,
        ]);
    }

    public function administrators(JsrBooking $quotation, string $subject, string $message, string $key): void
    {
        $recipients = User::query()->whereHas('roles', fn ($query) => $query->whereIn('name', [UserRole::Admin->value, UserRole::SuperAdmin->value]))->pluck('email')->all();
        if (config('services.brokerage.admin_email')) {
            $recipients[] = config('services.brokerage.admin_email');
        }
        foreach (array_unique($recipients) as $email) {
            $this->enqueue($quotation, $email, 'admin', $subject, $message, $key);
        }
    }

    /**
     * @param  array<string, string|int|float|null>  $templateOverrides
     */
    private function enqueue(
        JsrBooking $quotation,
        string $recipient,
        string $audience,
        string $subject,
        string $message,
        string $key,
        ?int $assignmentId = null,
        ?BookingMailEvent $event = null,
        array $templateOverrides = [],
        bool $attachInvoice = false,
    ): ?int {
        $templateKey = null;
        $bodyHtml = null;

        if ($event !== null) {
            $templateService = $this->templates ?? app(CommunicationTemplateService::class);
            $rendered = $templateService->renderSystemEvent($event, $quotation, [
                'notes' => $message,
                ...$templateOverrides,
            ]);
            if ($rendered !== null) {
                $subject = $rendered['subject'];
                $bodyHtml = $rendered['body_html'];
                $templateKey = $event->value;
            }
        }

        $deduplicationKey = hash('sha256', $quotation->id.'|'.$recipient.'|'.$key);

        $inserted = DB::table('flight_deliveries')->insertOrIgnore([
            'jsr_booking_id' => $quotation->id,
            'flight_assignment_id' => $assignmentId,
            'recipient' => $recipient,
            'audience' => $audience,
            'template_key' => $templateKey,
            'subject' => $subject,
            'message' => $message,
            'body_html' => $bodyHtml,
            'attach_invoice' => $attachInvoice,
            'deduplication_key' => $deduplicationKey,
            'available_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($inserted === 0) {
            return null;
        }

        return (int) DB::table('flight_deliveries')
            ->where('deduplication_key', $deduplicationKey)
            ->value('id');
    }

    /** @return array{quotation:JsrBooking,delivery:stdClass,link:string,templateBodyHtml:?string} */
    public function viewData(stdClass $delivery): array
    {
        $quotation = JsrBooking::query()
            ->with('service', 'stops', 'revisions.aircraft.type', 'approvedRevision.aircraft.type', 'approvedRevision.assignment.operator', 'payment', 'operator')
            ->findOrFail($delivery->jsr_booking_id);
        $assignment = $delivery->flight_assignment_id ? FlightAssignment::query()->findOrFail($delivery->flight_assignment_id) : null;
        $link = match ($delivery->audience) {
            'operator' => $assignment->reviewUrl(),
            'admin' => route('admin.flights.show', $quotation),
            default => $quotation->customerUrl(),
        };
        $templateBodyHtml = $delivery->body_html ?? null;

        return compact('quotation', 'delivery', 'link', 'templateBodyHtml');
    }

    public function deliverPending(int $limit = 50): int
    {
        $ids = DB::table('flight_deliveries')->whereNull('sent_at')->where('available_at', '<=', now())->where(function ($query): void {
            $query->whereNull('claimed_at')->orWhere('claimed_at', '<', now()->subMinutes(10));
        })->orderBy('id')->limit($limit)->pluck('id');
        $sent = 0;
        foreach ($ids as $id) {
            if ($this->deliverRecord((int) $id)) {
                $sent++;
            }
        }

        return $sent;
    }

    public function deliverById(?int $id): bool
    {
        if (! $id) {
            return false;
        }

        return $this->deliverRecord($id);
    }

    private function deliverRecord(int $id): bool
    {
        $claimed = DB::table('flight_deliveries')
            ->where('id', $id)
            ->whereNull('sent_at')
            ->where(function ($query): void {
                $query->whereNull('claimed_at')->orWhere('claimed_at', '<', now()->subMinutes(10));
            })
            ->update(['claimed_at' => now(), 'attempts' => DB::raw('attempts + 1')]);

        if (! $claimed) {
            return false;
        }

        $delivery = DB::table('flight_deliveries')->find($id);
        if (! $delivery) {
            return false;
        }

        try {
            $viewData = $this->viewData($delivery);
            $pdfData = null;
            $pdfFilename = null;

            if (! empty($delivery->attach_invoice) && $viewData['quotation']->booking_number && $viewData['quotation']->isPaid()) {
                $quotation = $viewData['quotation'];
                $pdfData = Pdf::loadView('public.flights.document', [
                    'quotation' => $quotation,
                    'kind' => 'invoice',
                ])->output();
                $pdfFilename = ($quotation->invoice_number ?: $quotation->booking_number).'-invoice.pdf';
            }

            Mail::send(new FlightDeliveryMail(
                $delivery->recipient,
                $delivery->subject,
                $viewData,
                $pdfData,
                $pdfFilename,
            ));

            DB::table('flight_deliveries')->where('id', $id)->update([
                'sent_at' => now(),
                'claimed_at' => null,
                'last_error' => null,
                'updated_at' => now(),
            ]);

            return true;
        } catch (Throwable $exception) {
            DB::table('flight_deliveries')->where('id', $id)->update([
                'claimed_at' => null,
                'last_error' => mb_substr($exception->getMessage(), 0, 2000),
                'available_at' => now()->addSeconds(min(86400, 60 * (2 ** min(10, $delivery->attempts)))),
                'updated_at' => now(),
            ]);
            report($exception);

            return false;
        }
    }
}
