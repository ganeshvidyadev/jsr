<?php

namespace App\Services;

use App\Enums\BookingMailEvent;
use App\Enums\FlightStatus;
use App\Mail\TemplatedBookingMail;
use App\Mail\VendorPackageBookingConfirmedMail;
use App\Models\FlightPayment;
use App\Models\JsrBooking;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class FlightPaymentService
{
    public function __construct(private readonly FlightWorkflowService $workflow, private readonly ReferenceNumberService $references, private readonly FlightDeliveryService $deliveries, private readonly FlightEstimateService $estimates) {}

    public function razorpayConfigured(): bool
    {
        return filled(config('services.razorpay.key_id')) && filled(config('services.razorpay.key_secret'));
    }

    private function gateway(): PendingRequest
    {
        if (! $this->razorpayConfigured()) {
            throw ValidationException::withMessages(['payment' => 'Online payment is not configured. Please contact the booking team.']);
        }

        return Http::baseUrl('https://api.razorpay.com/v1')->withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))->acceptJson()->timeout(20)->connectTimeout(5);
    }

    public function accept(JsrBooking $quotation, int $revisionId): FlightPayment
    {
        $gateway = $this->gateway();
        foreach (['company_name', 'company_address', 'contact_email', 'contact_phone', 'privacy_url', 'terms_url', 'cancellation_url', 'weather_url', 'permission_url'] as $setting) {
            if (! $this->estimates->setting($setting)) {
                throw ValidationException::withMessages(['payment' => 'The booking team must complete company and policy information before collecting payment.']);
            }
        }
        $createOrder = false;
        $payment = DB::transaction(function () use ($quotation, $revisionId, &$createOrder): FlightPayment {
            $quotation = JsrBooking::query()->lockForUpdate()->findOrFail($quotation->id);
            $revision = $quotation->approvedRevision;
            if (! $revision || $revision->id !== $revisionId || $revision->valid_until->isPast() || $quotation->departure_at->isPast()) {
                throw ValidationException::withMessages(['quotation' => 'This quotation has expired or changed. Please request operator review.']);
            }
            $existing = $quotation->payment;
            if ($existing) {
                $this->workflow->requireStatus($quotation, [FlightStatus::PaymentPending, FlightStatus::PaymentFailed]);
                if (! $existing->gateway_order_id) {
                    throw ValidationException::withMessages(['payment' => 'Your payment order is being reconciled. Do not create another payment. Contact the booking team.']);
                }

                return $existing;
            }
            $this->workflow->requireStatus($quotation, [FlightStatus::CustomerApprovalPending]);
            $this->estimates->assertEligible($revision->aircraft, $quotation);
            $this->workflow->transition($quotation, FlightStatus::CustomerAccepted, 'customer', 'Customer accepted revision '.$revision->number);
            $this->workflow->transition($quotation, FlightStatus::PaymentPending, 'customer', 'Gateway order requested');
            $createOrder = true;

            return $quotation->payment()->create(['flight_revision_id' => $revision->id, 'reference' => $this->references->next('FP'), 'status' => 'ORDER_CREATING', 'amount' => $revision->total, 'currency' => $revision->currency]);
        }, 3);
        if (! $createOrder) {
            return $payment;
        }
        try {
            $order = $gateway->post('/orders', ['amount' => FlightMoney::minor($payment->amount), 'currency' => $payment->currency, 'receipt' => $payment->reference, 'notes' => ['quotation' => $quotation->reference]])->throw()->json();
            $this->attachOrder($payment, $order);
        } catch (Throwable $exception) {
            $payment->update(['status' => 'ORDER_UNCERTAIN']);
            $this->deliveries->administrators($quotation, 'Payment order requires reconciliation', 'Verify the gateway order by receipt '.$payment->reference.' before any retry.', 'order-uncertain');
            report($exception);
            throw ValidationException::withMessages(['payment' => 'The gateway order could not be verified. The booking team must reconcile it before another attempt.']);
        }

        return $payment->refresh();
    }

    /** @param array<string,mixed> $order */
    private function attachOrder(FlightPayment $payment, array $order): void
    {
        if (empty($order['id']) || ($order['receipt'] ?? null) !== $payment->reference || ($order['amount'] ?? null) !== FlightMoney::minor($payment->amount) || ($order['currency'] ?? null) !== $payment->currency) {
            throw ValidationException::withMessages(['payment' => 'Gateway order does not match the approved quotation.']);
        }
        DB::transaction(function () use ($payment, $order): void {
            $payment = FlightPayment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->paid_at) {
                throw ValidationException::withMessages(['payment' => 'A paid order cannot be relinked.']);
            }
            if ($payment->gateway_order_id && $payment->gateway_order_id !== $order['id']) {
                throw ValidationException::withMessages(['payment' => 'A different gateway order is already attached.']);
            }
            $payment->update(['gateway_order_id' => $order['id'], 'status' => FlightStatus::PaymentPending->value]);
        });
    }

    public function reconcileOrder(FlightPayment $payment, string $orderId): void
    {
        $order = $this->gateway()->get('/orders/'.rawurlencode($orderId))->throw()->json();
        $this->attachOrder($payment, $order);
        $this->workflow->audit($payment->quotation, 'payment-order-reconciled', 'admin', $orderId);
    }

    /** @param array<string,mixed> $event */
    public function webhook(string $eventId, array $event): void
    {
        $eventType = $event['event'] ?? '';
        if (! in_array($eventType, ['payment.captured', 'payment.failed', 'refund.processed'], true)) {
            return;
        }
        DB::transaction(function () use ($eventId, $event, $eventType): void {
            if (DB::table('flight_webhook_events')->where('event_id', $eventId)->exists()) {
                return;
            }
            $entity = data_get($event, $eventType === 'refund.processed' ? 'payload.refund.entity' : 'payload.payment.entity', []);
            $lookup = FlightPayment::query();
            $payment = $eventType === 'refund.processed' ? $lookup->where('gateway_payment_id', $entity['payment_id'] ?? '')->first() : $lookup->where('gateway_order_id', $entity['order_id'] ?? '')->first();
            if (! $payment) {
                throw ValidationException::withMessages(['payment' => 'Unknown gateway order or payment. Reconciliation is required.']);
            }
            $quotation = JsrBooking::query()->lockForUpdate()->findOrFail($payment->jsr_booking_id);
            $payment = FlightPayment::query()->lockForUpdate()->findOrFail($payment->id);
            if (DB::table('flight_webhook_events')->where('event_id', $eventId)->exists()) {
                return;
            }
            if (empty($entity['id']) || ($entity['amount'] ?? null) !== FlightMoney::minor($payment->amount)) {
                throw ValidationException::withMessages(['payment' => 'Gateway amount does not match the payment order.']);
            }
            if ($eventType === 'refund.processed') {
                if (($entity['status'] ?? '') !== 'processed' || ! $payment->paid_at || ($entity['receipt'] ?? '') !== $payment->reference || ($payment->gateway_refund_id && $payment->gateway_refund_id !== $entity['id'])) {
                    throw ValidationException::withMessages(['refund' => 'Refund does not match the authorized full refund.']);
                }
                if ($quotation->status !== FlightStatus::PaymentRefunded) {
                    $this->workflow->requireStatus($quotation, [FlightStatus::RefundPending]);
                    $payment->update(['gateway_refund_id' => $entity['id'], 'refunded_amount' => $payment->amount, 'status' => FlightStatus::PaymentRefunded->value]);
                    $this->workflow->transition($quotation, FlightStatus::PaymentRefunded, 'gateway', 'Full refund verified by gateway webhook');
                    $this->deliveries->customer($quotation, 'Payment refunded', 'The gateway has verified your full refund of '.$payment->currency.' '.$payment->amount.'.', 'refunded');
                }
            } else {
                if (($entity['currency'] ?? '') !== $payment->currency) {
                    throw ValidationException::withMessages(['payment' => 'Gateway currency does not match the order.']);
                }
                if ($eventType === 'payment.captured') {
                    if (($entity['status'] ?? '') !== 'captured' || ($entity['captured'] ?? false) !== true) {
                        throw ValidationException::withMessages(['payment' => 'Payment has not been captured.']);
                    }
                    if ($payment->paid_at && $payment->gateway_payment_id !== $entity['id']) {
                        throw ValidationException::withMessages(['payment' => 'Another captured payment requires reconciliation.']);
                    }
                    if (! $payment->paid_at) {
                        $this->capture($quotation, $payment, $entity);
                    }
                } elseif (! $payment->paid_at && $quotation->status === FlightStatus::PaymentPending) {
                    if (($entity['status'] ?? '') !== 'failed') {
                        throw ValidationException::withMessages(['payment' => 'Invalid payment failure event.']);
                    }
                    $payment->update(['status' => FlightStatus::PaymentFailed->value]);
                    $this->workflow->transition($quotation, FlightStatus::PaymentFailed, 'gateway', 'Gateway reported a failed payment attempt');
                }
            }
            DB::table('flight_webhook_events')->insert(['event_id' => $eventId, 'event_type' => $eventType, 'created_at' => now()]);
        }, 3);
    }

    /**
     * Create or reuse a Razorpay order for an approved helicopter package booking.
     */
    public function createPackageOrder(JsrBooking $booking): FlightPayment
    {
        $gateway = $this->gateway();
        $createOrder = false;

        $payment = DB::transaction(function () use ($booking, &$createOrder): FlightPayment {
            $booking = JsrBooking::query()->lockForUpdate()->findOrFail($booking->id);
            if (! $booking->isPackage() || ! in_array($booking->status, [FlightStatus::PaymentPending, FlightStatus::PaymentFailed], true)) {
                throw ValidationException::withMessages(['payment' => 'This package booking is not awaiting payment.']);
            }
            if ((float) $booking->total_amount <= 0) {
                throw ValidationException::withMessages(['payment' => 'Booking amount must be positive before initiating payment.']);
            }

            $existing = $booking->payment;
            if ($existing) {
                if ($existing->paid_at) {
                    throw ValidationException::withMessages(['payment' => 'This booking has already been paid.']);
                }
                if ($existing->gateway_order_id) {
                    return $existing;
                }
                $createOrder = true;

                return $existing;
            }

            $createOrder = true;

            return $booking->payment()->create([
                'flight_revision_id' => null,
                'reference' => $this->references->next('FP'),
                'status' => 'ORDER_CREATING',
                'amount' => $booking->total_amount,
                'currency' => $booking->currency ?: 'INR',
            ]);
        }, 3);

        if (! $createOrder) {
            return $payment;
        }

        try {
            $order = $gateway->post('/orders', [
                'amount' => FlightMoney::minor($payment->amount),
                'currency' => $payment->currency,
                'receipt' => $payment->reference,
                'notes' => [
                    'booking_number' => (string) $booking->booking_number,
                    'booking_type' => 'package',
                ],
            ])->throw()->json();
            $this->attachOrder($payment, $order);
        } catch (Throwable $exception) {
            $payment->update(['status' => 'ORDER_UNCERTAIN']);
            $this->deliveries->administrators($booking, 'Package payment order requires reconciliation', 'Verify the gateway order by receipt '.$payment->reference.' before any retry.', 'order-uncertain');
            report($exception);
            throw ValidationException::withMessages(['payment' => 'The gateway order could not be initialized. Please try again or contact the booking team.']);
        }

        return $payment->refresh();
    }

    /**
     * Verify Razorpay Checkout callback signature server-side and capture immediately.
     */
    public function verifyCheckout(JsrBooking $booking, string $orderId, string $paymentId, string $signature): FlightPayment
    {
        $gateway = $this->gateway();
        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, (string) config('services.razorpay.key_secret'));
        if (! hash_equals($expected, $signature)) {
            throw ValidationException::withMessages(['payment' => 'Payment signature verification failed. Please contact the booking team.']);
        }

        $entity = $gateway->get('/payments/'.rawurlencode($paymentId))->throw()->json();
        if (($entity['id'] ?? '') !== $paymentId || ($entity['order_id'] ?? '') !== $orderId) {
            throw ValidationException::withMessages(['payment' => 'Gateway payment does not match this booking order.']);
        }

        if (($entity['status'] ?? '') === 'authorized' && ! ($entity['captured'] ?? false)) {
            $entity = $gateway->post('/payments/'.rawurlencode($paymentId).'/capture', [
                'amount' => $entity['amount'],
                'currency' => $entity['currency'],
            ])->throw()->json();
        }

        if (($entity['status'] ?? '') !== 'captured' || ($entity['captured'] ?? false) !== true) {
            throw ValidationException::withMessages(['payment' => 'Payment has not been captured by Razorpay yet.']);
        }

        return DB::transaction(function () use ($booking, $orderId, $entity): FlightPayment {
            $lockedBooking = JsrBooking::query()->lockForUpdate()->findOrFail($booking->id);
            $payment = FlightPayment::query()->where('jsr_booking_id', $lockedBooking->id)->lockForUpdate()->firstOrFail();

            if ($payment->gateway_order_id !== $orderId) {
                throw ValidationException::withMessages(['payment' => 'Gateway order ID mismatch.']);
            }
            if (($entity['amount'] ?? null) !== FlightMoney::minor($payment->amount) || ($entity['currency'] ?? '') !== $payment->currency) {
                throw ValidationException::withMessages(['payment' => 'Gateway amount or currency mismatch.']);
            }

            if (! $payment->paid_at) {
                $this->capture($lockedBooking, $payment, $entity);
            }

            return $payment->refresh();
        }, 3);
    }

    /** @param array<string,mixed> $entity */
    private function capture(JsrBooking $quotation, FlightPayment $payment, array $entity): void
    {
        if ($quotation->isPackage()) {
            $payment->update([
                'gateway_payment_id' => $entity['id'],
                'status' => FlightStatus::PaymentSuccessful->value,
                'paid_at' => now(),
            ]);
            $this->completePackageBooking($quotation, (string) ($payment->gateway_payment_id ?: $payment->reference));

            return;
        }

        $this->workflow->requireStatus($quotation, [FlightStatus::PaymentPending, FlightStatus::PaymentFailed]);
        $payment->update(['gateway_payment_id' => $entity['id'], 'status' => FlightStatus::PaymentSuccessful->value, 'paid_at' => now()]);
        $this->workflow->transition($quotation, FlightStatus::PaymentSuccessful, 'gateway', 'Captured payment verified server-side');
        $company = $this->buildCompanySnapshot();
        $quotation->update(['booking_number' => $this->references->next('FB'), 'invoice_number' => $this->references->next('INV'), 'company_snapshot' => $company, 'payment_status' => 'paid', 'payment_reference' => $payment->reference, 'payment_method' => 'razorpay', 'paid_at' => $payment->paid_at]);
        $this->workflow->transition($quotation, FlightStatus::BookingRequestSent, 'gateway', 'Paid booking created and operator delivery queued');
        $this->workflow->transition($quotation, FlightStatus::OperationalConfirmationPending, 'system', 'Awaiting final operator operational confirmation');
        if ($quotation->departure_at->isPast() || (isset($entity['created_at']) && Carbon::createFromTimestamp($entity['created_at'])->gt($payment->revision->valid_until))) {
            $this->workflow->cancel($quotation, 'Payment arrived outside the quotation or travel window; operations must review the refund.');
            $this->deliveries->administrators($quotation, 'Late captured payment requires refund review', $payment->reference, 'late-payment');

            return;
        }
        $assignment = $quotation->approvedRevision->assignment;
        $assignment->update(['expires_at' => $quotation->departure_at->copy()->addDays(2)]);
        $this->deliveries->operator($quotation, $assignment, 'Paid booking request '.$quotation->booking_number, 'Payment is verified. Review site permissions and provide final operational confirmation and reporting instructions.', 'paid', BookingMailEvent::BookingPaymentVendor);
        $this->deliveries->administrators($quotation, 'Payment verified; operational confirmation pending', $quotation->booking_number, 'paid');
        $this->deliveries->customer($quotation, 'Payment received for '.$quotation->booking_number, 'Your payment receipt is available. Booking confirmation number: '.$quotation->booking_number.'.', 'paid', BookingMailEvent::PaymentConfirmedFinal);
    }

    /**
     * Allow Admin or Super Admin to manually mark customer payment done after vendor quotation approval.
     *
     * @param  array<string, mixed>  $data
     */
    public function markPaymentDone(JsrBooking $quotation, User $actor, array $data = []): FlightPayment
    {
        abort_unless($actor->isSuperAdmin() || $actor->isAdmin(), 403, 'Only Admin or Super Admin can mark payment done.');
        $actorRole = $actor->isSuperAdmin() ? 'super-admin' : 'admin';

        $customerDeliveryId = null;

        $payment = DB::transaction(function () use ($quotation, $actor, $actorRole, $data, &$customerDeliveryId): FlightPayment {
            $quotation = JsrBooking::query()->lockForUpdate()->findOrFail($quotation->id);
            if ($quotation->isPackage()) {
                throw ValidationException::withMessages(['payment' => 'Use package booking management for package payments.']);
            }
            if ($quotation->isPaid()) {
                throw ValidationException::withMessages(['payment' => 'Customer payment has already been marked as paid.']);
            }
            $this->workflow->requireStatus($quotation, [
                FlightStatus::CustomerApprovalPending,
                FlightStatus::CustomerAccepted,
                FlightStatus::PaymentPending,
                FlightStatus::PaymentFailed,
            ]);

            $revision = $quotation->approvedRevision;
            if (! $revision) {
                throw ValidationException::withMessages(['payment' => 'Vendor must approve a quotation revision before marking payment done.']);
            }

            $paidAt = now();
            $payment = $quotation->payment;
            if ($payment) {
                $payment->update([
                    'flight_revision_id' => $revision->id,
                    'status' => FlightStatus::PaymentSuccessful->value,
                    'amount' => $revision->total,
                    'currency' => $revision->currency,
                    'paid_at' => $paidAt,
                ]);
            } else {
                $payment = $quotation->payment()->create([
                    'flight_revision_id' => $revision->id,
                    'reference' => $this->references->next('FP'),
                    'status' => FlightStatus::PaymentSuccessful->value,
                    'amount' => $revision->total,
                    'currency' => $revision->currency,
                    'paid_at' => $paidAt,
                ]);
            }

            $quotation->setRelation('payment', $payment);

            if ($quotation->status === FlightStatus::CustomerApprovalPending) {
                $this->workflow->transition($quotation, FlightStatus::CustomerAccepted, $actorRole, 'Quotation accepted on offline/manual payment confirmation');
            }
            if ($quotation->status === FlightStatus::CustomerAccepted) {
                $this->workflow->transition($quotation, FlightStatus::PaymentPending, $actorRole, 'Manual payment collection recorded');
            }

            $method = (string) ($data['payment_method'] ?? 'bank_transfer');
            $reference = ! empty($data['payment_reference'])
                ? trim((string) $data['payment_reference'])
                : $payment->reference;

            $this->workflow->transition(
                $quotation,
                FlightStatus::PaymentSuccessful,
                $actorRole,
                'Customer payment marked done by '.$actorRole.' (Ref: '.$reference.')'
            );

            $quotation->update([
                'booking_number' => $quotation->booking_number ?: $this->references->next('FB'),
                'invoice_number' => $quotation->invoice_number ?: $this->references->next('INV'),
                'company_snapshot' => $this->buildCompanySnapshot(),
                'payment_status' => 'paid',
                'payment_reference' => $reference,
                'payment_method' => $method,
                'marked_paid_by_user_id' => $actor->id,
                'payment_notes' => $data['payment_notes'] ?? null,
                'paid_at' => $paidAt,
            ]);

            $this->workflow->transition($quotation, FlightStatus::BookingRequestSent, $actorRole, 'Payment recorded; ready for vendor payment');
            $this->workflow->transition($quotation, FlightStatus::OperationalConfirmationPending, 'system', 'Awaiting vendor payout and operational confirmation');

            if ($quotation->approvedRevision?->assignment) {
                $quotation->approvedRevision->assignment->update([
                    'expires_at' => $quotation->departure_at->copy()->addDays(2),
                ]);
            }

            $this->deliveries->administrators(
                $quotation,
                'Customer payment marked done · '.$quotation->booking_number,
                'Payment of '.$quotation->currency.' '.$payment->amount.' marked done by '.$actor->name.' (Ref: '.$reference.'). Proceed with vendor payment.',
                'manual-paid-'.$quotation->id
            );

            $customerDeliveryId = $this->deliveries->customer(
                $quotation,
                'Payment received for '.$quotation->booking_number,
                'Your payment of '.$quotation->currency.' '.number_format((float) $payment->amount, 2).' has been recorded (Ref: '.$reference.'). Booking number: '.$quotation->booking_number.'.',
                'paid',
                BookingMailEvent::PaymentConfirmedFinal,
                attachInvoice: false
            );

            return $payment->refresh();
        }, 3);

        $this->deliveries->deliverById($customerDeliveryId);

        return $payment;
    }

    /**
     * Record vendor payout after customer payment is done, send booking confirmation mail to vendor,
     * and then re-send mail to customer with PDF Tax Invoice for JSR AVIATION PRIVATE LIMITED.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordVendorPayment(JsrBooking $quotation, User $actor, array $data): void
    {
        abort_unless($actor->isSuperAdmin() || $actor->isAdmin(), 403, 'Only Admin or Super Admin can record vendor payment.');
        $actorRole = $actor->isSuperAdmin() ? 'super-admin' : 'admin';

        $vendorDeliveryId = null;
        $customerDeliveryId = null;

        DB::transaction(function () use ($quotation, $actor, $actorRole, $data, &$vendorDeliveryId, &$customerDeliveryId): void {
            $quotation = JsrBooking::query()->lockForUpdate()->findOrFail($quotation->id);
            if ($quotation->isPackage()) {
                throw ValidationException::withMessages(['vendor_payment' => 'Use package booking management for package bookings.']);
            }
            if (! $quotation->isPaid()) {
                throw ValidationException::withMessages(['vendor_payment' => 'Customer payment must be marked done before paying the vendor.']);
            }
            if ($quotation->isVendorPaid()) {
                throw ValidationException::withMessages(['vendor_payment' => 'Vendor payment has already been recorded for this booking.']);
            }

            $revision = $quotation->approvedRevision;
            if (! $revision) {
                throw ValidationException::withMessages(['vendor_payment' => 'An approved quotation revision is required before paying the vendor.']);
            }

            $assignment = $revision->assignment;
            if (! $assignment) {
                throw ValidationException::withMessages(['vendor_payment' => 'No operator assignment is linked to the approved quotation.']);
            }

            $bookingNumber = $quotation->booking_number ?: $this->references->next('FB');
            $invoiceNumber = $quotation->invoice_number ?: $this->references->next('INV');
            $vendorAmount = number_format((float) $data['vendor_paid_amount'], 2, '.', '');
            $vendorMethod = (string) ($data['vendor_payment_method'] ?? 'bank_transfer');
            $vendorReference = ! empty($data['vendor_payment_reference'])
                ? trim((string) $data['vendor_payment_reference'])
                : 'VP-'.$bookingNumber;

            $quotation->update([
                'booking_number' => $bookingNumber,
                'invoice_number' => $invoiceNumber,
                'company_snapshot' => $quotation->company_snapshot ?: $this->buildCompanySnapshot(),
                'vendor_payment_status' => 'paid',
                'vendor_paid_amount' => $vendorAmount,
                'vendor_payment_method' => $vendorMethod,
                'vendor_payment_reference' => $vendorReference,
                'vendor_paid_at' => now(),
                'vendor_paid_by_user_id' => $actor->id,
                'vendor_payment_notes' => $data['vendor_payment_notes'] ?? null,
            ]);

            $assignment->update([
                'expires_at' => $assignment->expires_at->gt($quotation->departure_at->copy()->addDays(2))
                    ? $assignment->expires_at
                    : $quotation->departure_at->copy()->addDays(2),
            ]);

            $methodLabel = ucwords(str_replace('_', ' ', $vendorMethod));
            $this->workflow->audit(
                $quotation,
                'vendor-payment-recorded',
                $actorRole,
                "Vendor payout {$quotation->currency} {$vendorAmount} via {$methodLabel} (Ref: {$vendorReference})"
            );

            $quotation->loadMissing('approvedRevision.assignment.operator', 'payment', 'service', 'stops');

            $vendorDeliveryId = $this->deliveries->operator(
                $quotation,
                $assignment,
                'Booking Confirmed & Vendor Payment Processed · '.$bookingNumber,
                "Booking confirmed! Payment of {$quotation->currency} {$vendorAmount} has been processed to your account via {$methodLabel} (Ref: {$vendorReference}). Please assign crew and confirm reporting details.",
                'vendor-payment-confirmed-'.$quotation->id,
                BookingMailEvent::BookingPaymentVendor
            );

            $customerDeliveryId = $this->deliveries->customer(
                $quotation,
                'Booking Confirmed & Tax Invoice (JSR AVIATION PRIVATE LIMITED) · '.$bookingNumber,
                'Your helicopter charter booking is confirmed with the operator. Please find attached your official PDF Tax Invoice issued by JSR AVIATION PRIVATE LIMITED (Invoice No: '.$invoiceNumber.').',
                'customer-invoice-'.$quotation->id.'-'.now()->format('Uu'),
                BookingMailEvent::PaymentConfirmedFinal,
                attachInvoice: true
            );
        }, 3);

        // Step 3: Send booking confirmation mail to vendor first
        $this->deliveries->deliverById($vendorDeliveryId);
        // Step 4: Then send mail again to customer with PDF invoice attached
        $this->deliveries->deliverById($customerDeliveryId);
    }

    /**
     * @return array<string, ?string>
     */
    private function buildCompanySnapshot(): array
    {
        $company = [];
        foreach (['company_name', 'company_address', 'gst_number', 'contact_email', 'contact_phone', 'privacy_url', 'terms_url', 'cancellation_url', 'weather_url', 'permission_url'] as $key) {
            $company[$key] = $this->estimates->setting($key);
        }
        if (empty($company['company_name'])) {
            $company['company_name'] = 'JSR AVIATION PRIVATE LIMITED';
        }

        return $company;
    }

    /**
     * Finalize a paid package booking and notify both vendor dispatch and customer.
     */
    public function completePackageBooking(JsrBooking $booking, string $paymentReference): void
    {
        $booking->update([
            'payment_status' => 'paid',
            'status' => FlightStatus::BookingConfirmed,
            'paid_at' => $booking->paid_at ?? now(),
            'payment_reference' => $paymentReference,
            'invoice_number' => $booking->invoice_number ?: $this->references->next('INV'),
        ]);

        $operator = $booking->operator ?? Operator::first();
        $vendorEmail = $operator?->email ?? config('mail.from.address', 'vendor@jsraviation.com');
        try {
            Mail::to($vendorEmail)->send(new VendorPackageBookingConfirmedMail($booking));
        } catch (Throwable $exception) {
            report($exception);
        }

        try {
            $rendered = app(CommunicationTemplateService::class)->renderSystemEvent(BookingMailEvent::PaymentConfirmedFinal, $booking);
            if ($rendered !== null && $booking->email) {
                Mail::to($booking->email)->send(new TemplatedBookingMail(
                    $booking,
                    $rendered['subject'],
                    $rendered['body_html']
                ));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function refund(JsrBooking $quotation, string $reason): void
    {
        $gateway = $this->gateway();
        $payment = DB::transaction(function () use ($quotation, $reason): FlightPayment {
            $quotation = JsrBooking::query()->lockForUpdate()->findOrFail($quotation->id);
            $this->workflow->requireStatus($quotation, [FlightStatus::BookingCancelled]);
            $payment = $quotation->payment;
            if (! $payment?->paid_at || $payment->refunded_amount !== '0.00') {
                throw ValidationException::withMessages(['refund' => 'Only a captured, unrefunded payment can be refunded.']);
            }
            $this->workflow->transition($quotation, FlightStatus::RefundPending, 'admin', $reason);
            $payment->update(['status' => 'REFUND_REQUESTING']);

            return $payment;
        });
        try {
            $refund = $gateway->post('/payments/'.rawurlencode($payment->gateway_payment_id).'/refund', ['amount' => FlightMoney::minor($payment->amount), 'receipt' => $payment->reference, 'notes' => ['reason' => $reason]])->throw()->json();
            if (empty($refund['id']) || ($refund['payment_id'] ?? '') !== $payment->gateway_payment_id || ($refund['amount'] ?? null) !== FlightMoney::minor($payment->amount)) {
                throw ValidationException::withMessages(['refund' => 'The gateway refund response requires reconciliation.']);
            }
            DB::transaction(function () use ($payment, $refund): void {
                $locked = FlightPayment::query()->lockForUpdate()->findOrFail($payment->id);
                if ($locked->status !== FlightStatus::PaymentRefunded->value) {
                    $locked->update(['gateway_refund_id' => $refund['id'], 'status' => FlightStatus::RefundPending->value]);
                }
            });
        } catch (Throwable $exception) {
            $this->deliveries->administrators($quotation, 'Refund requires gateway reconciliation', 'Check refund receipt '.$payment->reference.' in the gateway. Do not submit another refund.', 'refund-uncertain');
            report($exception);
            throw ValidationException::withMessages(['refund' => 'Refund outcome is awaiting gateway reconciliation. Do not retry the refund.']);
        }
    }
}
