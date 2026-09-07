<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case AwaitingPayment = 'awaiting-payment';
    case AwaitingOperatorConfirmation = 'awaiting-operator-confirmation';
    case Confirmed = 'confirmed';
    case InOperation = 'in-operation';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
}
