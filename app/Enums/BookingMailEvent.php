<?php

namespace App\Enums;

enum BookingMailEvent: string
{
    case BookingRequestOperator = 'booking_request_operator';
    case CustomerConfirmation = 'customer_confirmation';
    case QuotationApprovedContinue = 'quotation_approved_continue';
    case PaymentConfirmedFinal = 'payment_confirmed_final';
    case FlightReminder24h = 'flight_reminder_24h';
    case FlightReminder2h = 'flight_reminder_2h';

    public function label(): string
    {
        return match ($this) {
            self::BookingRequestOperator => 'Booking Request to Operator',
            self::CustomerConfirmation => 'Customer Confirmation Mail',
            self::QuotationApprovedContinue => 'Approved Quotation & Continue to Booking',
            self::PaymentConfirmedFinal => 'Final Confirmed Booking Mail (After Payment)',
            self::FlightReminder24h => '24 Hours Before Departure Reminder (Cron)',
            self::FlightReminder2h => '2 Hours Before Departure Reminder (Cron)',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::BookingRequestOperator => 'Sent to the helicopter operator when a new charter request or package booking is assigned.',
            self::CustomerConfirmation => 'Sent to the customer immediately after submitting a charter or package booking request.',
            self::QuotationApprovedContinue => 'Sent to the customer after quotation approval with updated price details and direct continue-to-booking link.',
            self::PaymentConfirmedFinal => 'Sent to the customer after payment succeeds with booking confirmation number and full itinerary details.',
            self::FlightReminder24h => 'Automated cron reminder sent 24 hours before departure so the customer is ready on time.',
            self::FlightReminder2h => 'Automated cron reminder sent 2 hours before departure with reporting reminder.',
        };
    }

    public function audience(): string
    {
        return match ($this) {
            self::BookingRequestOperator => 'operator',
            default => 'customer',
        };
    }

    /**
     * @return list<string>
     */
    public function variables(): array
    {
        return [
            'customer_name',
            'customer_email',
            'customer_phone',
            'reference',
            'booking_number',
            'confirmation_number',
            'route',
            'departure_at',
            'passengers',
            'aircraft_name',
            'operator_name',
            'hourly_rate',
            'flight_hours',
            'total_amount',
            'currency',
            'valid_until',
            'action_url',
            'continue_booking_url',
            'invoice_url',
            'notes',
        ];
    }

    public function defaultSubject(): string
    {
        return match ($this) {
            self::BookingRequestOperator => 'Booking Request {{reference}} · {{route}}',
            self::CustomerConfirmation => 'Request Received: {{reference}} · {{route}}',
            self::QuotationApprovedContinue => 'Quotation Approved for {{reference}} · Continue to Booking',
            self::PaymentConfirmedFinal => 'Booking Confirmed: {{confirmation_number}} · {{route}}',
            self::FlightReminder24h => 'Reminder: Your Helicopter Flight {{confirmation_number}} is in 24 Hours',
            self::FlightReminder2h => 'Urgent Reminder: Helicopter Flight {{confirmation_number}} Departs in 2 Hours',
        };
    }

    public function defaultBodyHtml(): string
    {
        return match ($this) {
            self::BookingRequestOperator => '<p>Hello <strong>{{operator_name}}</strong>,</p>'
                .'<p>You have received a new helicopter booking request <strong>{{reference}}</strong>.</p>'
                .'<ul>'
                .'<li><strong>Route:</strong> {{route}}</li>'
                .'<li><strong>Departure:</strong> {{departure_at}}</li>'
                .'<li><strong>Passengers:</strong> {{passengers}}</li>'
                .'<li><strong>Helicopter:</strong> {{aircraft_name}}</li>'
                .'<li><strong>Estimated Amount:</strong> {{currency}} {{total_amount}}</li>'
                .'</ul>'
                .'<p><a href="{{action_url}}" style="display:inline-block;padding:10px 18px;background:#1e40af;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:600;">Review &amp; Submit Quotation</a></p>',

            self::CustomerConfirmation => '<p>Dear <strong>{{customer_name}}</strong>,</p>'
                .'<p>Thank you for submitting your helicopter request with JSR Aviation. Your reference number is <strong>{{reference}}</strong>.</p>'
                .'<ul>'
                .'<li><strong>Route:</strong> {{route}}</li>'
                .'<li><strong>Departure:</strong> {{departure_at}}</li>'
                .'<li><strong>Passengers:</strong> {{passengers}}</li>'
                .'<li><strong>Estimated Total:</strong> {{currency}} {{total_amount}}</li>'
                .'</ul>'
                .'<p>Our aviation dispatch team and operator are reviewing availability. You will receive an updated quotation once confirmed.</p>'
                .'<p><a href="{{action_url}}" style="display:inline-block;padding:10px 18px;background:#1e40af;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:600;">Track Request Status</a></p>',

            self::QuotationApprovedContinue => '<p>Dear <strong>{{customer_name}}</strong>,</p>'
                .'<p>Good news! Your helicopter quotation <strong>{{reference}}</strong> has been approved and updated by <strong>{{operator_name}}</strong>.</p>'
                .'<ul>'
                .'<li><strong>Route:</strong> {{route}}</li>'
                .'<li><strong>Departure:</strong> {{departure_at}}</li>'
                .'<li><strong>Helicopter:</strong> {{aircraft_name}}</li>'
                .'<li><strong>Updated Total Payable:</strong> {{currency}} {{total_amount}}</li>'
                .'<li><strong>Valid Until:</strong> {{valid_until}}</li>'
                .'</ul>'
                .'<p>{{notes}}</p>'
                .'<p><a href="{{continue_booking_url}}" style="display:inline-block;padding:12px 22px;background:#15803d;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:700;">Continue to Booking &amp; Payment &rarr;</a></p>',

            self::PaymentConfirmedFinal => '<p>Dear <strong>{{customer_name}}</strong>,</p>'
                .'<p>Your payment is received and your helicopter booking is confirmed!</p>'
                .'<p style="padding:12px 16px;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:8px;">'
                .'<strong>Confirmation Number:</strong> {{confirmation_number}}<br>'
                .'<strong>Reference:</strong> {{reference}}'
                .'</p>'
                .'<ul>'
                .'<li><strong>Route:</strong> {{route}}</li>'
                .'<li><strong>Departure:</strong> {{departure_at}}</li>'
                .'<li><strong>Passengers:</strong> {{passengers}}</li>'
                .'<li><strong>Helicopter:</strong> {{aircraft_name}}</li>'
                .'<li><strong>Operator:</strong> {{operator_name}}</li>'
                .'<li><strong>Total Paid:</strong> {{currency}} {{total_amount}}</li>'
                .'</ul>'
                .'<p><a href="{{action_url}}" style="display:inline-block;padding:10px 18px;background:#1e40af;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:600;">View Confirmed Booking &amp; Documents</a></p>',

            self::FlightReminder24h => '<p>Dear <strong>{{customer_name}}</strong>,</p>'
                .'<p>This is a friendly reminder that your helicopter flight <strong>{{confirmation_number}}</strong> departs in approximately <strong>24 hours</strong>.</p>'
                .'<ul>'
                .'<li><strong>Route:</strong> {{route}}</li>'
                .'<li><strong>Scheduled Departure:</strong> {{departure_at}}</li>'
                .'<li><strong>Helicopter:</strong> {{aircraft_name}}</li>'
                .'<li><strong>Operator:</strong> {{operator_name}}</li>'
                .'</ul>'
                .'<p>Please keep government-issued photo IDs ready for all passengers and arrive on time per your reporting instructions.</p>'
                .'<p><a href="{{action_url}}" style="display:inline-block;padding:10px 18px;background:#1e40af;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:600;">View Flight Details</a></p>',

            self::FlightReminder2h => '<p>Dear <strong>{{customer_name}}</strong>,</p>'
                .'<p><strong>Final Departure Reminder:</strong> Your helicopter flight <strong>{{confirmation_number}}</strong> is scheduled to depart in <strong>2 hours</strong>.</p>'
                .'<ul>'
                .'<li><strong>Route:</strong> {{route}}</li>'
                .'<li><strong>Scheduled Departure:</strong> {{departure_at}}</li>'
                .'<li><strong>Passengers:</strong> {{passengers}}</li>'
                .'<li><strong>Helicopter:</strong> {{aircraft_name}}</li>'
                .'</ul>'
                .'<p>Please proceed to your reporting helipad/terminal on time with valid ID documents.</p>'
                .'<p><a href="{{action_url}}" style="display:inline-block;padding:10px 18px;background:#b45309;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:600;">View Reporting Instructions</a></p>',
        };
    }
}
