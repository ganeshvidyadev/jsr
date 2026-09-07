<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\CustomerQuoteStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\CustomerQuoteOption;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private readonly ReferenceNumberService $references) {}

    public function createFromAcceptedOption(CustomerQuoteOption $option): Booking
    {
        $option->loadMissing('customerQuote.charterRequest.customer', 'operatorQuote.aircraft');
        if ($option->customerQuote->status !== CustomerQuoteStatus::Accepted || ! $option->is_selected) {
            throw ValidationException::withMessages(['quote' => 'Only the selected option of an accepted quotation can be booked.']);
        }

        return DB::transaction(fn (): Booking => Booking::query()->create(['booking_number' => $this->references->next('HB'), 'charter_request_id' => $option->customerQuote->charter_request_id, 'customer_id' => $option->customerQuote->charterRequest->customer_id, 'customer_quote_option_id' => $option->id, 'operator_id' => $option->operatorQuote->operator_id, 'aircraft_id' => $option->operatorQuote->aircraft_id, 'total_amount' => $option->total_amount, 'outstanding_amount' => $option->total_amount, 'currency' => $option->currency, 'status' => BookingStatus::AwaitingPayment]));
    }

    public function recordPayment(Booking $booking, array $data, User $user): Payment
    {
        return DB::transaction(function () use ($booking, $data, $user): Payment {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if ($data['amount'] > $locked->outstanding_amount) {
                throw ValidationException::withMessages(['amount' => 'Payment exceeds the outstanding amount.']);
            }
            $payment = $locked->payments()->create([...$data, 'payment_reference' => $this->references->next('PAY'), 'currency' => $locked->currency, 'status' => PaymentStatus::Paid, 'paid_at' => now(), 'recorded_by_user_id' => $user->id]);
            $paid = $locked->payments()->where('status', PaymentStatus::Paid->value)->sum('amount');
            $locked->update(['paid_amount' => $paid, 'outstanding_amount' => $locked->total_amount - $paid, 'status' => $paid >= $locked->total_amount ? BookingStatus::AwaitingOperatorConfirmation : BookingStatus::AwaitingPayment]);

            return $payment;
        });
    }

    public function confirmOperator(Booking $booking, User $user, ?string $notes = null): Booking
    {
        if ($booking->status !== BookingStatus::AwaitingOperatorConfirmation || $booking->outstanding_amount > 0) {
            throw ValidationException::withMessages(['booking' => 'Full payment is required before operator confirmation.']);
        }
        $booking->update(['operator_confirmed_at' => now(), 'operator_confirmed_by_user_id' => $user->id, 'operator_confirmation_notes' => $notes, 'status' => BookingStatus::Confirmed]);

        return $booking->refresh();
    }
}
