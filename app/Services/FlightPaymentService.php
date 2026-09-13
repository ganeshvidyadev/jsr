<?php

namespace App\Services;

use App\Enums\FlightStatus;
use App\Models\FlightBooking;
use App\Models\FlightPayment;
use App\Models\FlightQuotation;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

class FlightPaymentService
{
    public function __construct(private readonly FlightWorkflowService $workflow, private readonly ReferenceNumberService $references, private readonly FlightDeliveryService $deliveries, private readonly FlightEstimateService $estimates) {}

    private function gateway(): PendingRequest
    {
        if (! config('services.razorpay.key_id') || ! config('services.razorpay.key_secret')) {
            throw ValidationException::withMessages(['payment' => 'Online payment is not configured. Please contact the booking team.']);
        }

        return Http::baseUrl('https://api.razorpay.com/v1')->withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))->acceptJson()->timeout(20)->connectTimeout(5);
    }

    public function accept(FlightQuotation $quotation, int $revisionId): FlightPayment
    {
        $gateway = $this->gateway();
        foreach (['company_name', 'company_address', 'contact_email', 'contact_phone', 'privacy_url', 'terms_url', 'cancellation_url', 'weather_url', 'permission_url'] as $setting) {
            if (! $this->estimates->setting($setting)) {
                throw ValidationException::withMessages(['payment' => 'The booking team must complete company and policy information before collecting payment.']);
            }
        }
        $createOrder = false;
        $payment = DB::transaction(function () use ($quotation, $revisionId, &$createOrder): FlightPayment {
            $quotation = FlightQuotation::query()->lockForUpdate()->findOrFail($quotation->id);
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
            $quotation = FlightQuotation::query()->lockForUpdate()->findOrFail($payment->flight_quotation_id);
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

    /** @param array<string,mixed> $entity */
    private function capture(FlightQuotation $quotation, FlightPayment $payment, array $entity): void
    {
        $this->workflow->requireStatus($quotation, [FlightStatus::PaymentPending, FlightStatus::PaymentFailed]);
        $payment->update(['gateway_payment_id' => $entity['id'], 'status' => FlightStatus::PaymentSuccessful->value, 'paid_at' => now()]);
        $this->workflow->transition($quotation, FlightStatus::PaymentSuccessful, 'gateway', 'Captured payment verified server-side');
        $company = [];
        foreach (['company_name', 'company_address', 'gst_number', 'contact_email', 'contact_phone', 'privacy_url', 'terms_url', 'cancellation_url', 'weather_url', 'permission_url'] as $key) {
            $company[$key] = $this->estimates->setting($key);
        }
        $booking = FlightBooking::query()->create(['flight_quotation_id' => $quotation->id, 'flight_payment_id' => $payment->id, 'number' => $this->references->next('FB'), 'invoice_number' => $this->references->next('INV'), 'status' => FlightStatus::BookingRequestSent, 'company_snapshot' => $company]);
        $this->workflow->transition($quotation, FlightStatus::BookingRequestSent, 'gateway', 'Paid booking created and operator delivery queued');
        $booking->update(['status' => FlightStatus::OperationalConfirmationPending]);
        $this->workflow->transition($quotation, FlightStatus::OperationalConfirmationPending, 'system', 'Awaiting final operator operational confirmation');
        if ($quotation->departure_at->isPast() || (isset($entity['created_at']) && Carbon::createFromTimestamp($entity['created_at'])->gt($payment->revision->valid_until))) {
            $this->workflow->cancel($quotation, 'Payment arrived outside the quotation or travel window; operations must review the refund.');
            $this->deliveries->administrators($quotation, 'Late captured payment requires refund review', $payment->reference, 'late-payment');

            return;
        }
        $assignment = $quotation->approvedRevision->assignment;
        $assignment->update(['expires_at' => $quotation->departure_at->copy()->addDays(2)]);
        $this->deliveries->operator($quotation, $assignment, 'Paid booking request '.$booking->number, 'Payment is verified. Review site permissions and provide final operational confirmation and reporting instructions.', 'paid');
        $this->deliveries->administrators($quotation, 'Payment verified; operational confirmation pending', $booking->number, 'paid');
        $this->deliveries->customer($quotation, 'Payment received for '.$booking->number, 'Your payment receipt is available. Booking is awaiting final operational confirmation; it is not yet confirmed.', 'paid');
    }

    public function refund(FlightQuotation $quotation, string $reason): void
    {
        $gateway = $this->gateway();
        $payment = DB::transaction(function () use ($quotation, $reason): FlightPayment {
            $quotation = FlightQuotation::query()->lockForUpdate()->findOrFail($quotation->id);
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
