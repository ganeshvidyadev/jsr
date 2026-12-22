<?php

namespace App\Services;

use App\Enums\BookingMailEvent;
use App\Models\CommunicationTemplate;
use App\Models\Customer;
use App\Models\JsrBooking;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

class CommunicationTemplateService
{
    /**
     * Extract unique {{variable_name}} placeholders from one or more strings.
     *
     * @return list<string>
     */
    public function extractVariables(string ...$texts): array
    {
        $found = [];
        foreach ($texts as $text) {
            if (preg_match_all('/{{\s*([a-zA-Z0-9_]+)\s*}}/', $text, $matches)) {
                foreach ($matches[1] as $key) {
                    $found[] = $key;
                }
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * Replace {{variable}} placeholders in a subject or HTML body.
     *
     * @param  array<string, string|int|float|null>  $variables
     */
    public function render(string $content, array $variables, bool $escapeHtml = true): string
    {
        return (string) preg_replace_callback('/{{\s*([a-zA-Z0-9_]+)\s*}}/', function (array $matches) use ($variables, $escapeHtml): string {
            $key = $matches[1];
            if (! array_key_exists($key, $variables)) {
                return '';
            }

            $value = (string) ($variables[$key] ?? '');

            return $escapeHtml ? e($value) : $value;
        }, $content);
    }

    /**
     * Strip dangerous HTML tags/attributes while keeping rich email HTML intact.
     */
    public function sanitizeHtml(string $html): string
    {
        $clean = preg_replace('#<(script|style|iframe|object|embed|form)[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $clean = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1="#"', $clean) ?? $clean;

        return trim($clean);
    }

    /**
     * Available dynamic variables per audience for template authoring & UI hints.
     *
     * @return array<string, array<string, string>>
     */
    public function audienceVariableCatalog(): array
    {
        return [
            'operators' => [
                'company_name' => 'Operator company name',
                'legal_name' => 'Registered legal name',
                'operator_number' => 'Operator reference number',
                'contact_person' => 'Primary contact person',
                'email' => 'Operator email address',
                'phone' => 'Operator phone number',
                'whatsapp' => 'Operator WhatsApp number',
                'city' => 'City',
                'state' => 'State',
                'country' => 'Country',
                'base_location' => 'Base location',
                'gst_number' => 'GST number',
                'status' => 'Verification status',
            ],
            'customers' => [
                'customer_name' => 'Customer full name',
                'first_name' => 'First name',
                'last_name' => 'Last name',
                'company' => 'Customer company',
                'customer_number' => 'Customer reference number',
                'email' => 'Customer email address',
                'phone' => 'Phone number',
                'whatsapp' => 'WhatsApp number',
                'city' => 'City',
                'state' => 'State',
                'country' => 'Country',
            ],
            'users' => [
                'name' => 'User full name',
                'email' => 'User email address',
                'role' => 'Assigned system role',
                'operator_name' => 'Linked operator company (if any)',
                'operator_role' => 'Operator user type (Admin / Manager / Sales Person)',
            ],
            'custom' => [
                'recipient_name' => 'Recipient name (entered at send time)',
                'email' => 'Recipient email address',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function resolveOperatorVariables(Operator $operator): array
    {
        return [
            'company_name' => (string) $operator->company_name,
            'legal_name' => (string) ($operator->legal_name ?: $operator->company_name),
            'operator_number' => (string) $operator->operator_number,
            'contact_person' => (string) $operator->contact_person,
            'email' => (string) $operator->email,
            'phone' => (string) $operator->phone,
            'whatsapp' => (string) ($operator->whatsapp ?? ''),
            'city' => (string) ($operator->city ?? ''),
            'state' => (string) ($operator->state ?? ''),
            'country' => (string) ($operator->country ?? ''),
            'base_location' => (string) ($operator->base_location ?? ''),
            'gst_number' => (string) ($operator->gst_number ?? ''),
            'status' => (string) ($operator->status->value ?? $operator->status),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function resolveCustomerVariables(?Customer $customer, ?User $user = null): array
    {
        $fullName = $customer
            ? trim($customer->first_name.' '.($customer->last_name ?? ''))
            : (string) ($user?->name ?? '');

        return [
            'customer_name' => $fullName,
            'name' => $fullName,
            'first_name' => (string) ($customer?->first_name ?? $user?->name ?? ''),
            'last_name' => (string) ($customer?->last_name ?? ''),
            'company' => (string) ($customer?->company ?? ''),
            'customer_number' => (string) ($customer?->customer_number ?? ''),
            'email' => (string) ($customer?->email ?? $user?->email ?? ''),
            'phone' => (string) ($customer?->phone ?? ''),
            'whatsapp' => (string) ($customer?->whatsapp ?? ''),
            'city' => (string) ($customer?->city ?? ''),
            'state' => (string) ($customer?->state ?? ''),
            'country' => (string) ($customer?->country ?? 'India'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function resolveUserVariables(User $user): array
    {
        $role = $user->roles->first()?->name ?? '';

        return [
            'name' => (string) $user->name,
            'email' => (string) $user->email,
            'role' => str($role)->replace('-', ' ')->title()->toString(),
            'operator_name' => (string) ($user->effectiveOperator()?->company_name ?? ''),
            'operator_role' => (string) ($user->operatorRoleLabel() ?? ''),
        ];
    }

    /**
     * @param  array<string, string|int|float|null>  $overrides
     * @return array<string, string>
     */
    public function resolveBookingVariables(JsrBooking $booking, array $overrides = []): array
    {
        $booking->loadMissing(['operator', 'aircraft.type', 'aircraftType', 'package', 'service', 'payment', 'approvedRevision.assignment.operator']);

        $operatorName = $booking->approvedRevision?->assignment?->operator?->company_name
            ?? $booking->operator?->company_name
            ?? 'JSR Aviation Partner';

        $aircraftName = $booking->aircraft
            ? trim(($booking->aircraft->type?->name ?? 'Helicopter').' ('.$booking->aircraft->registration_number.')')
            : ($booking->aircraftType?->name ?? $booking->package?->name ?? 'Helicopter Charter');

        $customerUrl = $booking->customerUrl();
        $continueBookingUrl = $booking->isPackage()
            ? route('packages.confirmation', $booking)
            : $customerUrl.'#accept-booking';

        $invoiceUrl = $booking->isPackage()
            ? route('customer.orders.package-invoice', $booking)
            : URL::temporarySignedRoute('flights.document', now()->addDays(7), ['quotation' => $booking, 'kind' => 'invoice']);

        $pickupStop = $booking->pickup['name'] ?? null;
        $dropoffStop = $booking->dropoff['name'] ?? null;

        $siteUrl = rtrim(config('app.url') ?: url('/'), '/');
        $siteHost = preg_replace('#^https?://#i', '', $siteUrl) ?: 'jsraviation.co.in';

        $defaults = [
            'customer_name' => (string) $booking->customer_name,
            'customer_email' => (string) $booking->email,
            'customer_phone' => (string) $booking->mobile,
            'reference' => (string) ($booking->reference ?: $booking->booking_number),
            'booking_number' => (string) ($booking->booking_number ?: $booking->reference),
            'confirmation_number' => (string) ($booking->booking_number ?: $booking->reference),
            'package_name' => (string) ($booking->package?->name ?? $booking->service?->name ?? 'Private Helicopter Charter'),
            'route' => $booking->routeLabel() ?: ($booking->package?->name ?? 'Charter Flight'),
            'pickup_name' => (string) ($pickupStop ?: 'Origin Helipad'),
            'dropoff_name' => (string) ($dropoffStop ?: 'Destination / As per itinerary'),
            'departure_at' => $booking->departure_at
                ? $booking->departure_at->format('d M Y, H:i').' IST'
                : '',
            'passengers' => (string) $booking->passengers,
            'baggage_kg' => number_format((float) $booking->baggage_kg, 0).' kg',
            'aircraft_name' => $aircraftName,
            'operator_name' => $operatorName,
            'hourly_rate' => number_format((float) $booking->hourly_rate, 2),
            'flight_hours' => number_format((float) $booking->flight_hours, 2),
            'total_amount' => number_format((float) $booking->total_amount, 2),
            'currency' => (string) ($booking->currency ?: 'INR'),
            'valid_until' => $booking->approvedRevision?->valid_until
                ? $booking->approvedRevision->valid_until->format('d M Y, H:i').' IST'
                : 'Subject to live aircraft & slot availability',
            'payment_reference' => (string) ($booking->payment_reference ?: ($booking->payment?->gateway_payment_id ?? $booking->payment?->reference ?? 'Pending')),
            'paid_at' => $booking->paid_at
                ? $booking->paid_at->format('d M Y, H:i').' IST'
                : 'Pending',
            'payment_url' => $continueBookingUrl,
            'action_url' => $customerUrl,
            'continue_booking_url' => $continueBookingUrl,
            'invoice_url' => $invoiceUrl,
            'website_url' => $siteUrl,
            'website_host' => $siteHost,
            'notes' => (string) ($booking->approvedRevision?->notes ?? $booking->vendor_notes ?? 'Please confirm aircraft availability, ferry positioning, and helipad/ATC permissions.'),
        ];

        foreach ($overrides as $key => $value) {
            if ($value !== null) {
                $defaults[$key] = (string) $value;
            }
        }

        return $defaults;
    }

    public function ensureSystemTemplates(): void
    {
        if (! Schema::hasTable('communication_templates')) {
            return;
        }

        foreach (BookingMailEvent::cases() as $event) {
            CommunicationTemplate::query()->firstOrCreate(
                ['key' => $event->value],
                [
                    'name' => $event->label(),
                    'category' => 'booking_workflow',
                    'audience' => $event->audience(),
                    'subject' => $event->defaultSubject(),
                    'body_html' => $event->defaultBodyHtml(),
                    'variables' => $event->variables(),
                    'is_active' => true,
                ]
            );
        }
    }

    /**
     * @param  array<string, string|int|float|null>  $overrides
     * @return array{subject: string, body_html: string, body_text: string, template: CommunicationTemplate}|null
     */
    public function renderSystemEvent(BookingMailEvent $event, JsrBooking $booking, array $overrides = []): ?array
    {
        if (! Schema::hasTable('communication_templates')) {
            return null;
        }

        $this->ensureSystemTemplates();

        $template = CommunicationTemplate::query()->where('key', $event->value)->first();
        if (! $template || ! $template->is_active) {
            return null;
        }

        $variables = $this->resolveBookingVariables($booking, $overrides);
        $subject = $this->render($template->subject, $variables, false);
        $bodyHtml = $this->render($template->body_html, $variables, true);
        $bodyText = trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</li>'], ["\n", "\n", "\n", "\n\n", "\n"], $bodyHtml))));

        return [
            'subject' => $subject,
            'body_html' => $bodyHtml,
            'body_text' => $bodyText,
            'template' => $template,
        ];
    }
}
