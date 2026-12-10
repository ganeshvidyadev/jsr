<?php

namespace App\Enums;

enum BookingMailEvent: string
{
    case BookingRequestOperator = 'booking_request_operator';
    case CustomerConfirmation = 'customer_confirmation';
    case QuotationApprovedContinue = 'quotation_approved_continue';
    case BookingPaymentVendor = 'booking_payment_vendor';
    case PaymentConfirmedFinal = 'payment_confirmed_final';
    case FlightReminder24h = 'flight_reminder_24h';
    case FlightReminder2h = 'flight_reminder_2h';

    public function label(): string
    {
        return match ($this) {
            self::BookingRequestOperator => 'Booking Request to Operator',
            self::CustomerConfirmation => 'Customer Confirmation Mail',
            self::QuotationApprovedContinue => 'Approved Quotation & Continue to Booking',
            self::BookingPaymentVendor => 'Final Booking Request to Vendor (After Payment)',
            self::PaymentConfirmedFinal => 'Final Confirmed Booking Mail (After Payment)',
            self::FlightReminder24h => '24 Hours Before Departure Reminder (Cron)',
            self::FlightReminder2h => '2 Hours Before Departure Reminder (Cron)',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::BookingRequestOperator => 'Sent to the helicopter operator when a new charter quotation request or package booking is assigned.',
            self::CustomerConfirmation => 'Sent to the customer immediately after submitting a charter or package booking request.',
            self::QuotationApprovedContinue => 'Sent to the customer after operator quotation approval with updated price details and direct payment link.',
            self::BookingPaymentVendor => 'Sent to the helicopter operator immediately after customer payment succeeds for final flight dispatch and crew clearance.',
            self::PaymentConfirmedFinal => 'Sent to the customer after payment succeeds with booking confirmation number, receipt details, and flight summary.',
            self::FlightReminder24h => 'Automated cron reminder sent 24 hours before departure so the customer is ready on time.',
            self::FlightReminder2h => 'Automated cron reminder sent 2 hours before departure with final reporting instructions.',
        };
    }

    public function audience(): string
    {
        return match ($this) {
            self::BookingRequestOperator, self::BookingPaymentVendor => 'operator',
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
            'package_name',
            'route',
            'pickup_name',
            'dropoff_name',
            'departure_at',
            'passengers',
            'baggage_kg',
            'aircraft_name',
            'operator_name',
            'hourly_rate',
            'flight_hours',
            'total_amount',
            'currency',
            'valid_until',
            'payment_reference',
            'paid_at',
            'payment_url',
            'action_url',
            'continue_booking_url',
            'invoice_url',
            'website_url',
            'website_host',
            'notes',
        ];
    }

    public function defaultSubject(): string
    {
        return match ($this) {
            self::BookingRequestOperator => 'Charter Quotation Request · {{reference}} · {{route}} ({{departure_at}})',
            self::CustomerConfirmation => 'Charter Request Received · {{reference}} · {{route}}',
            self::QuotationApprovedContinue => 'Quotation Approved for {{reference}} · {{currency}} {{total_amount}} — Complete Booking',
            self::BookingPaymentVendor => 'PAID Dispatch Request · {{confirmation_number}} · {{route}}',
            self::PaymentConfirmedFinal => 'Booking Confirmed: {{confirmation_number}} · {{route}}',
            self::FlightReminder24h => 'Reminder: Your Helicopter Flight {{confirmation_number}} is in 24 Hours',
            self::FlightReminder2h => 'Urgent Reminder: Helicopter Flight {{confirmation_number}} Departs in 2 Hours',
        };
    }

    public function defaultBodyHtml(): string
    {
        return match ($this) {
            self::BookingRequestOperator => '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">'
                .'<tr><td style="font-size:14.5px;line-height:1.6;color:#1e293b;padding-bottom:14px;">Dear <strong>{{operator_name}}</strong>,<br><br>JSR Aviation requests you to review availability and submit your quotation for the helicopter mission listed below. Kindly respond or update status via our portal.</td></tr>'
                .'<tr><td>'
                .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #cbd5e1;border-radius:10px;border-collapse:separate;overflow:hidden;">'
                .'<tr><td style="padding:16px 20px;border-bottom:1px solid #e2e8f0;background:#ffffff;">'
                .'<div style="font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#64748b;">{{package_name}}</div>'
                .'<div style="font-size:18px;font-weight:800;color:#0f172a;margin-top:4px;">#{{reference}} · {{route}}</div>'
                .'</td></tr>'
                .'<tr><td style="padding:18px 20px;font-size:13.5px;line-height:1.75;color:#1e293b;">'
                .'<strong>Flight Date &amp; Time:</strong> {{departure_at}}<br>'
                .'<strong>Request Reference:</strong> {{reference}}<br><br>'
                .'<strong>Mission Unit</strong><br>'
                .'<strong>Passengers:</strong> {{passengers}} Pax<br>'
                .'<strong>Baggage:</strong> {{baggage_kg}}<br>'
                .'<strong>Aircraft:</strong> {{aircraft_name}}<br>'
                .'<strong>Block Hours:</strong> {{flight_hours}} Hrs @ {{currency}} {{hourly_rate}}/hr<br>'
                .'<strong>Estimated Value:</strong> {{currency}} {{total_amount}}<br><br>'
                .'<strong>Pick-Up:</strong> {{pickup_name}}<br>'
                .'<strong>Drop-Off:</strong> {{dropoff_name}}<br><br>'
                .'<strong>Note:</strong> {{notes}} Request coordinated via <a href="{{website_url}}" style="color:#1e40af;text-decoration:underline;">{{website_host}}</a>.'
                .'</td></tr>'
                .'</table>'
                .'</td></tr>'
                .'<tr><td align="center" style="padding-top:22px;padding-bottom:6px;">'
                .'<a href="{{action_url}}" style="display:inline-block;padding:13px 28px;background:#133b4d;color:#fbbf24;text-decoration:none;border-radius:8px;font-weight:700;font-size:14.5px;">Review &amp; Submit Quotation &rarr;</a>'
                .'</td></tr>'
                .'</table>',

            self::CustomerConfirmation => '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">'
                .'<tr><td style="font-size:14.5px;line-height:1.6;color:#1e293b;padding-bottom:14px;">Dear <strong>{{customer_name}}</strong>,<br><br>Thank you for submitting your helicopter charter request on JSR Aviation. Our verified operators are checking aircraft positioning, crew roster, and helipad slot feasibility.</td></tr>'
                .'<tr><td>'
                .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #cbd5e1;border-radius:10px;border-collapse:separate;overflow:hidden;">'
                .'<tr><td style="padding:16px 20px;border-bottom:1px solid #e2e8f0;background:#ffffff;">'
                .'<div style="font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#64748b;">Charter Request Logged · No Payment Due Yet</div>'
                .'<div style="font-size:18px;font-weight:800;color:#0f172a;margin-top:4px;">#{{reference}} · {{package_name}}</div>'
                .'</td></tr>'
                .'<tr><td style="padding:18px 20px;font-size:13.5px;line-height:1.75;color:#1e293b;">'
                .'<strong>Departure Date &amp; Time:</strong> {{departure_at}}<br>'
                .'<strong>Request Reference:</strong> {{reference}}<br><br>'
                .'<strong>Route:</strong> {{route}}<br>'
                .'<strong>Pick-Up:</strong> {{pickup_name}}<br>'
                .'<strong>Drop-Off:</strong> {{dropoff_name}}<br>'
                .'<strong>Passengers:</strong> {{passengers}} Pax · Baggage {{baggage_kg}}<br>'
                .'<strong>Indicative Estimate:</strong> {{currency}} {{total_amount}}<br><br>'
                .'<strong>Note:</strong> Requested via <a href="{{website_url}}" style="color:#1e40af;text-decoration:underline;">{{website_host}}</a>. We will email your updated operator-confirmed quotation shortly.'
                .'</td></tr>'
                .'</table>'
                .'</td></tr>'
                .'<tr><td align="center" style="padding-top:22px;padding-bottom:6px;">'
                .'<a href="{{action_url}}" style="display:inline-block;padding:13px 28px;background:#133b4d;color:#fbbf24;text-decoration:none;border-radius:8px;font-weight:700;font-size:14.5px;">Track Charter Request &rarr;</a>'
                .'</td></tr>'
                .'</table>',

            self::QuotationApprovedContinue => '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">'
                .'<tr><td style="font-size:14.5px;line-height:1.6;color:#1e293b;padding-bottom:14px;">Dear <strong>{{customer_name}}</strong>,<br><br>Your helicopter quotation has been approved by <strong>{{operator_name}}</strong>. Review your confirmed fare below and click the payment button to lock your charter slot.</td></tr>'
                .'<tr><td>'
                .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #cbd5e1;border-radius:10px;border-collapse:separate;overflow:hidden;">'
                .'<tr><td style="padding:16px 20px;border-bottom:1px solid #e2e8f0;background:#ffffff;">'
                .'<div style="font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#15803d;">Quotation Approved · Ready for Payment</div>'
                .'<div style="font-size:18px;font-weight:800;color:#0f172a;margin-top:4px;">#{{reference}} · {{currency}} {{total_amount}}</div>'
                .'</td></tr>'
                .'<tr><td style="padding:18px 20px;font-size:13.5px;line-height:1.75;color:#1e293b;">'
                .'<strong>Flight Date &amp; Time:</strong> {{departure_at}}<br>'
                .'<strong>Offer Valid Until:</strong> {{valid_until}}<br><br>'
                .'<strong>Charter Summary</strong><br>'
                .'<strong>Operator:</strong> {{operator_name}}<br>'
                .'<strong>Helicopter:</strong> {{aircraft_name}}<br>'
                .'<strong>Passengers:</strong> {{passengers}} Pax ({{flight_hours}} Billable Hrs)<br>'
                .'<strong>Pick-Up:</strong> {{pickup_name}}<br>'
                .'<strong>Drop-Off:</strong> {{dropoff_name}}<br>'
                .'<strong>Updated Payable Total:</strong> <span style="font-size:15px;font-weight:800;color:#15803d;">{{currency}} {{total_amount}}</span><br><br>'
                .'<strong>Operator Note:</strong> {{notes}} (<a href="{{website_url}}" style="color:#1e40af;text-decoration:underline;">{{website_host}}</a>)'
                .'</td></tr>'
                .'</table>'
                .'</td></tr>'
                .'<tr><td align="center" style="padding-top:22px;padding-bottom:6px;">'
                .'<a href="{{continue_booking_url}}" style="display:inline-block;padding:13px 28px;background:#133b4d;color:#fbbf24;text-decoration:none;border-radius:8px;font-weight:700;font-size:14.5px;">Continue to Payment &rarr;</a>'
                .'</td></tr>'
                .'</table>',

            self::BookingPaymentVendor => '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">'
                .'<tr><td style="font-size:14.5px;line-height:1.6;color:#1e293b;padding-bottom:14px;">Dear <strong>{{operator_name}}</strong>,<br><br>Customer payment is verified for the helicopter booking listed below. Kindly assign crew, confirm site/ATC clearances, and issue final dispatch clearance in the portal.</td></tr>'
                .'<tr><td>'
                .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #cbd5e1;border-radius:10px;border-collapse:separate;overflow:hidden;">'
                .'<tr><td style="padding:16px 20px;border-bottom:1px solid #e2e8f0;background:#ffffff;">'
                .'<div style="font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#15803d;">PAID BOOKING · FINAL DISPATCH REQUEST</div>'
                .'<div style="font-size:18px;font-weight:800;color:#0f172a;margin-top:4px;">#{{confirmation_number}} · {{package_name}}</div>'
                .'</td></tr>'
                .'<tr><td style="padding:18px 20px;font-size:13.5px;line-height:1.75;color:#1e293b;">'
                .'<strong>Flight Date &amp; Time:</strong> {{departure_at}}<br>'
                .'<strong>Confirmation No:</strong> {{confirmation_number}}<br>'
                .'<strong>Payment Ref:</strong> {{payment_reference}} ({{currency}} {{total_amount}})<br><br>'
                .'<strong>Passenger &amp; Aircraft Details</strong><br>'
                .'<strong>Lead Passenger:</strong> {{customer_name}}<br>'
                .'<strong>Phone:</strong> {{customer_phone}}<br>'
                .'<strong>Email:</strong> {{customer_email}}<br>'
                .'<strong>Manifest:</strong> {{passengers}} Pax · {{aircraft_name}}<br><br>'
                .'<strong>Pick-Up:</strong> {{pickup_name}}<br>'
                .'<strong>Drop-Off:</strong> {{dropoff_name}}<br><br>'
                .'<strong>Note:</strong> Paid booking processed via <a href="{{website_url}}" style="color:#1e40af;text-decoration:underline;">{{website_host}}</a>.'
                .'</td></tr>'
                .'</table>'
                .'</td></tr>'
                .'<tr><td align="center" style="padding-top:22px;padding-bottom:6px;">'
                .'<a href="{{action_url}}" style="display:inline-block;padding:13px 28px;background:#133b4d;color:#fbbf24;text-decoration:none;border-radius:8px;font-weight:700;font-size:14.5px;">Confirm Slot &amp; Dispatch Flight &rarr;</a>'
                .'</td></tr>'
                .'</table>',

            self::PaymentConfirmedFinal => '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">'
                .'<tr><td style="font-size:14.5px;line-height:1.6;color:#1e293b;padding-bottom:14px;">Dear <strong>{{customer_name}}</strong>,<br><br>Thank you! Your online payment has been received and your helicopter booking is confirmed. Please retain your confirmation number below for boarding and security clearance.</td></tr>'
                .'<tr><td>'
                .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #cbd5e1;border-radius:10px;border-collapse:separate;overflow:hidden;">'
                .'<tr><td style="padding:16px 20px;border-bottom:1px solid #e2e8f0;background:#ffffff;">'
                .'<div style="font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#15803d;">PAYMENT CONFIRMED · BOOKING LOCKED</div>'
                .'<div style="font-size:18px;font-weight:800;color:#0f172a;margin-top:4px;">#{{confirmation_number}} · {{package_name}}</div>'
                .'</td></tr>'
                .'<tr><td style="padding:18px 20px;font-size:13.5px;line-height:1.75;color:#1e293b;">'
                .'<strong>Flight Date &amp; Time:</strong> {{departure_at}}<br>'
                .'<strong>Confirmation No:</strong> {{confirmation_number}}<br>'
                .'<strong>Transaction Ref:</strong> {{payment_reference}}<br>'
                .'<strong>Total Paid:</strong> <span style="font-weight:800;color:#15803d;">{{currency}} {{total_amount}}</span><br><br>'
                .'<strong>Itinerary Summary</strong><br>'
                .'<strong>Operator:</strong> {{operator_name}}<br>'
                .'<strong>Helicopter:</strong> {{aircraft_name}}<br>'
                .'<strong>Passengers:</strong> {{passengers}} Pax · Baggage {{baggage_kg}}<br>'
                .'<strong>Pick-Up:</strong> {{pickup_name}}<br>'
                .'<strong>Drop-Off:</strong> {{dropoff_name}}<br><br>'
                .'<strong>Note:</strong> Booked via <a href="{{website_url}}" style="color:#1e40af;text-decoration:underline;">{{website_host}}</a>. You can download your Tax Invoice from <a href="{{invoice_url}}" style="color:#1e40af;text-decoration:underline;">here</a>.'
                .'</td></tr>'
                .'</table>'
                .'</td></tr>'
                .'<tr><td align="center" style="padding-top:22px;padding-bottom:6px;">'
                .'<a href="{{action_url}}" style="display:inline-block;padding:13px 28px;background:#133b4d;color:#fbbf24;text-decoration:none;border-radius:8px;font-weight:700;font-size:14.5px;">View Confirmed Booking &amp; Invoice &rarr;</a>'
                .'</td></tr>'
                .'</table>',

            self::FlightReminder24h => '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">'
                .'<tr><td style="font-size:14.5px;line-height:1.6;color:#1e293b;padding-bottom:14px;">Dear <strong>{{customer_name}}</strong>,<br><br>This is your 24-hour pre-flight reminder for your confirmed helicopter departure tomorrow. Kindly ensure all passengers are ready with valid government photo ID.</td></tr>'
                .'<tr><td>'
                .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #cbd5e1;border-radius:10px;border-collapse:separate;overflow:hidden;">'
                .'<tr><td style="padding:16px 20px;border-bottom:1px solid #e2e8f0;background:#ffffff;">'
                .'<div style="font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#1e40af;">T-24 HOURS · PRE-FLIGHT REMINDER</div>'
                .'<div style="font-size:18px;font-weight:800;color:#0f172a;margin-top:4px;">#{{confirmation_number}} · {{route}}</div>'
                .'</td></tr>'
                .'<tr><td style="padding:18px 20px;font-size:13.5px;line-height:1.75;color:#1e293b;">'
                .'<strong>Scheduled Departure:</strong> {{departure_at}}<br>'
                .'<strong>Operator:</strong> {{operator_name}}<br>'
                .'<strong>Helicopter:</strong> {{aircraft_name}}<br>'
                .'<strong>Passengers:</strong> {{passengers}} Pax · Baggage {{baggage_kg}}<br>'
                .'<strong>Pick-Up:</strong> {{pickup_name}}<br>'
                .'<strong>Drop-Off:</strong> {{dropoff_name}}<br><br>'
                .'<strong>Checklist:</strong> Report 45 minutes prior to departure with original photo ID and soft luggage. View updates on <a href="{{website_url}}" style="color:#1e40af;text-decoration:underline;">{{website_host}}</a>.'
                .'</td></tr>'
                .'</table>'
                .'</td></tr>'
                .'<tr><td align="center" style="padding-top:22px;padding-bottom:6px;">'
                .'<a href="{{action_url}}" style="display:inline-block;padding:13px 28px;background:#133b4d;color:#fbbf24;text-decoration:none;border-radius:8px;font-weight:700;font-size:14.5px;">View Reporting Instructions &rarr;</a>'
                .'</td></tr>'
                .'</table>',

            self::FlightReminder2h => '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">'
                .'<tr><td style="font-size:14.5px;line-height:1.6;color:#1e293b;padding-bottom:14px;">Dear <strong>{{customer_name}}</strong>,<br><br><strong>Final Boarding Reminder:</strong> Your helicopter flight departs in approximately <strong>2 hours</strong>. Please proceed to your departure helipad / VIP terminal now.</td></tr>'
                .'<tr><td>'
                .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #cbd5e1;border-radius:10px;border-collapse:separate;overflow:hidden;">'
                .'<tr><td style="padding:16px 20px;border-bottom:1px solid #e2e8f0;background:#ffffff;">'
                .'<div style="font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#b45309;">T-2 HOURS · URGENT DISPATCH ALERT</div>'
                .'<div style="font-size:18px;font-weight:800;color:#0f172a;margin-top:4px;">#{{confirmation_number}} · {{route}}</div>'
                .'</td></tr>'
                .'<tr><td style="padding:18px 20px;font-size:13.5px;line-height:1.75;color:#1e293b;">'
                .'<strong>Departure Time:</strong> {{departure_at}}<br>'
                .'<strong>Helicopter:</strong> {{aircraft_name}}<br>'
                .'<strong>Passengers:</strong> {{passengers}} Pax<br>'
                .'<strong>Pick-Up:</strong> {{pickup_name}}<br>'
                .'<strong>Drop-Off:</strong> {{dropoff_name}}<br><br>'
                .'<strong>Note:</strong> Coordinated via <a href="{{website_url}}" style="color:#1e40af;text-decoration:underline;">{{website_host}}</a>.'
                .'</td></tr>'
                .'</table>'
                .'</td></tr>'
                .'<tr><td align="center" style="padding-top:22px;padding-bottom:6px;">'
                .'<a href="{{action_url}}" style="display:inline-block;padding:13px 28px;background:#133b4d;color:#fbbf24;text-decoration:none;border-radius:8px;font-weight:700;font-size:14.5px;">Open Gate &amp; Reporting Brief &rarr;</a>'
                .'</td></tr>'
                .'</table>',
        };
    }
}
