<?php

namespace App\Enums;

enum CharterRequestStatus: string
{
    case New = 'new';
    case Reviewing = 'reviewing';
    case OperatorSearch = 'operator-search';
    case AwaitingOperatorQuote = 'awaiting-operator-quote';
    case QuoteReceived = 'quote-received';
    case CustomerQuoteSent = 'customer-quote-sent';
    case Negotiation = 'negotiation';
    case Accepted = 'accepted';
    case PaymentPending = 'payment-pending';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Lost = 'lost';
}
