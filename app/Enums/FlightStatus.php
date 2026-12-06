<?php

namespace App\Enums;

enum FlightStatus: string
{
    case Draft = 'DRAFT';
    case EstimateGenerated = 'ESTIMATE_GENERATED';
    case OperatorApprovalPending = 'OPERATOR_APPROVAL_PENDING';
    case OperatorApproved = 'OPERATOR_APPROVED';
    case OperatorRejected = 'OPERATOR_REJECTED';
    case CustomerApprovalPending = 'CUSTOMER_APPROVAL_PENDING';
    case CustomerAccepted = 'CUSTOMER_ACCEPTED';
    case CustomerRejected = 'CUSTOMER_REJECTED';
    case PaymentPending = 'PAYMENT_PENDING';
    case PaymentSuccessful = 'PAYMENT_SUCCESSFUL';
    case PaymentFailed = 'PAYMENT_FAILED';
    case BookingRequestSent = 'BOOKING_REQUEST_SENT';
    case OperationalConfirmationPending = 'OPERATIONAL_CONFIRMATION_PENDING';
    case BookingConfirmed = 'BOOKING_CONFIRMED';
    case BookingCancelled = 'BOOKING_CANCELLED';
    case RefundPending = 'REFUND_PENDING';
    case PaymentRefunded = 'PAYMENT_REFUNDED';
    case FlightDispatched = 'FLIGHT_DISPATCHED';

    public function label(): string
    {
        return ucwords(strtolower(str_replace('_', ' ', $this->value)));
    }
}
