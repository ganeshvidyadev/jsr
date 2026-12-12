<?php

namespace App\Http\Controllers\Public;

use App\Enums\BookingMailEvent;
use App\Enums\BookingType;
use App\Enums\CustomerType;
use App\Enums\FlightStatus;
use App\Http\Controllers\Controller;
use App\Mail\TemplatedBookingMail;
use App\Mail\VendorPackageBookingRequestedMail;
use App\Models\Aircraft;
use App\Models\Customer;
use App\Models\HelicopterPackage;
use App\Models\JsrBooking;
use App\Models\Operator;
use App\Models\User;
use App\Services\CommunicationTemplateService;
use App\Services\FlightMoney;
use App\Services\FlightPaymentService;
use App\Services\MarginService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function __construct(
        protected MarginService $marginService
    ) {}

    public function index(): View
    {
        $packages = HelicopterPackage::query()
            ->where('is_active', true)
            ->with(['aircraft.base', 'operator'])
            ->get()
            ->map(function (HelicopterPackage $package) {
                $package->display_hourly_price = $this->marginService->applyMargin($package->hourly_price);
                $package->display_total_price = $this->marginService->applyMargin($package->total_price);

                return $package;
            });

        return view('packages.index', compact('packages'));
    }

    public function show(HelicopterPackage $package): View
    {
        abort_unless($package->is_active, 404);

        $package->load(['aircraft.type', 'aircraft.base', 'operator']);
        $package->display_hourly_price = $this->marginService->applyMargin($package->hourly_price);
        $package->display_total_price = $this->marginService->applyMargin($package->total_price);

        // Fetch helicopters available at the package's helipads/bases
        $availableHelicopters = Aircraft::query()
            ->with(['type', 'operator', 'base'])
            ->where('status', 'active')
            ->whereNotNull('hourly_price')
            ->get()
            ->filter(fn (Aircraft $ac): bool => filled($ac->type?->name ?? $ac->type?->model))
            ->map(function (Aircraft $ac) {
                $ac->display_hourly_rate = $this->marginService->applyMargin($ac->effectiveHourlyPrice());

                return $ac;
            })
            ->values();

        return view('packages.show', [
            'package' => $package,
            'availableHelicopters' => $availableHelicopters,
            'marginService' => $this->marginService,
        ]);
    }

    public function book(Request $request, HelicopterPackage $package): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:25'],
            'origin_helipad' => ['required', 'string', 'max:150'],
            'destination_venue' => ['nullable', 'string', 'max:255'],
            'departure_date' => ['required', 'date', 'after_or_equal:today'],
            'departure_time' => ['nullable', 'string', 'max:30'],
            'passengers' => ['required', 'integer', 'min:1', 'max:12'],
            'aircraft_id' => ['nullable', 'exists:aircraft,id'],
            'special_notes' => ['nullable', 'string', 'max:1000'],
            'estimated_flight_hours' => ['nullable', 'numeric', 'min:0.5', 'max:50'],
        ]);

        // Find or create customer and user account
        $user = auth()->user();
        if (! $user) {
            $user = User::firstOrCreate(
                ['email' => strtolower($data['customer_email'])],
                [
                    'name' => $data['customer_name'],
                    'password' => Hash::make(Str::random(24)),
                    'email_verified_at' => now(),
                ]
            );

            if (! $user->hasRole('customer')) {
                $user->assignRole('customer');
            }
        }

        $nameParts = explode(' ', trim($data['customer_name']), 2);
        $firstName = $nameParts[0];
        $lastName = $nameParts[1] ?? 'Customer';

        $customer = Customer::query()->where('email', strtolower($data['customer_email']))->first();
        if (! $customer) {
            Customer::create([
                'user_id' => $user->id,
                'customer_number' => 'CUS-'.date('Y').'-'.strtoupper(Str::random(6)),
                'customer_type' => CustomerType::Individual,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => strtolower($data['customer_email']),
                'phone' => $data['customer_phone'],
                'country' => 'India',
            ]);
        } elseif (! $customer->user_id) {
            $customer->update(['user_id' => $user->id]);
        }

        // Determine aircraft and operator
        $aircraft = null;
        if (! empty($data['aircraft_id'])) {
            $aircraft = Aircraft::find($data['aircraft_id']);
        } elseif ($package->aircraft_id) {
            $aircraft = $package->aircraft;
        }

        $operator = $aircraft?->operator ?? $package->operator ?? Operator::first();

        // Calculate hours and pricing
        $flightHours = ! empty($data['estimated_flight_hours'])
            ? (float) $data['estimated_flight_hours']
            : (float) $package->total_flight_hours;

        if ($flightHours <= 0) {
            $flightHours = 2.0; // standard default
        }

        $hourlyRate = $aircraft?->hourly_price
            ? (float) $aircraft->effectiveHourlyPrice()
            : (float) $package->hourly_price;

        $baseAmount = round($flightHours * $hourlyRate, 2);
        $marginAmount = $this->marginService->calculateMargin($baseAmount);
        $totalAmount = round($baseAmount + $marginAmount, 2);

        $bookingNumber = 'HPB-'.date('Y').'-'.strtoupper(Str::random(6));

        $booking = JsrBooking::create([
            'reference' => $bookingNumber,
            'booking_number' => $bookingNumber,
            'booking_type' => BookingType::Package,
            'helicopter_package_id' => $package->id,
            'user_id' => $user->id,
            'operator_id' => $operator?->id,
            'aircraft_id' => $aircraft?->id,
            'aircraft_type_id' => $aircraft?->aircraft_type_id,
            'customer_name' => $data['customer_name'],
            'email' => strtolower($data['customer_email']),
            'mobile' => $data['customer_phone'],
            'pickup' => ['name' => $data['origin_helipad'], 'source' => 'custom', 'location_type' => 'non-airport'],
            'dropoff' => ['name' => $data['destination_venue'] ?? ($package->name.' Destination'), 'source' => 'custom', 'location_type' => 'non-airport'],
            'departure_at' => Carbon::parse($data['departure_date'].' '.($data['departure_time'] ?? '10:00 AM')),
            'passengers' => (int) $data['passengers'],
            'flight_hours' => $flightHours,
            'hourly_rate' => $hourlyRate,
            'base_amount' => $baseAmount,
            'margin_amount' => $marginAmount,
            'total_amount' => $totalAmount,
            'currency' => 'INR',
            'status' => FlightStatus::OperatorApprovalPending,
            'payment_status' => 'pending',
            'permission_required' => true,
            'customer_notes' => $data['special_notes'] ?? null,
            'submitted_at' => now(),
        ]);

        // Send mail to Vendor operations desk
        $vendorEmail = $operator?->email ?? config('mail.from.address', 'vendor@jsraviation.com');
        try {
            Mail::to($vendorEmail)->send(new VendorPackageBookingRequestedMail($booking));
        } catch (\Throwable) {
            // Mail delivery fallback in dev/test
        }

        // Send confirmation mail to Customer
        $this->sendCustomerTemplateMail($booking, BookingMailEvent::CustomerConfirmation);

        // If user wasn't logged in, log them in so they can see their portal immediately
        if (! auth()->check()) {
            auth()->login($user);
        }

        return redirect()->route('packages.confirmation', $booking)
            ->with('status', 'Booking request submitted successfully! Your request has been forwarded to the helicopter vendor for slot clearance.');
    }

    public function confirmation(JsrBooking $booking, FlightPaymentService $payments): View
    {
        abort_unless($booking->isPackage(), 404);
        $booking->load(['package', 'stops', 'aircraft.type', 'operator', 'payment']);

        return view('packages.confirmation', [
            'booking' => $booking,
            'razorpayConfigured' => $payments->razorpayConfigured(),
        ]);
    }

    public function createRazorpayOrder(Request $request, JsrBooking $booking, FlightPaymentService $payments): JsonResponse
    {
        abort_unless($request->user()?->id === $booking->user_id, 403, 'Sign in as the booking customer to pay.');
        abort_unless($booking->isPackage() && in_array($booking->status, [FlightStatus::PaymentPending, FlightStatus::PaymentFailed], true), 409, 'This booking is not awaiting payment.');

        $payment = $payments->createPackageOrder($booking);

        return response()->json([
            'key' => config('services.razorpay.key_id'),
            'order_id' => $payment->gateway_order_id,
            'amount' => FlightMoney::minor($payment->amount),
            'currency' => $payment->currency,
            'name' => 'JSR Aviation',
            'description' => $booking->booking_number,
            'prefill' => [
                'name' => $booking->customer_name,
                'email' => $booking->email,
                'contact' => $booking->mobile,
            ],
        ]);
    }

    public function verifyRazorpayPayment(Request $request, JsrBooking $booking, FlightPaymentService $payments): RedirectResponse
    {
        abort_unless($request->user()?->id === $booking->user_id, 403, 'Sign in as the booking customer to pay.');
        abort_unless($booking->isPackage(), 404);

        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:120'],
            'razorpay_payment_id' => ['required', 'string', 'max:120'],
            'razorpay_signature' => ['required', 'string', 'max:256'],
        ]);

        $payments->verifyCheckout(
            $booking,
            $data['razorpay_order_id'],
            $data['razorpay_payment_id'],
            $data['razorpay_signature'],
        );

        return redirect()->route('customer.orders.index')
            ->with('status', 'Payment successful! Booking confirmed and slot locked. You can now download your official Tax Invoice.');
    }

    public function simulatePayment(Request $request, JsrBooking $booking, FlightPaymentService $payments): RedirectResponse
    {
        abort_unless($request->user()?->id === $booking->user_id, 403, 'Sign in as the booking customer to pay.');
        abort_unless($booking->isPackage() && $booking->status === FlightStatus::PaymentPending, 409, 'This booking is not awaiting payment.');

        $payments->completePackageBooking($booking, 'JSR-PAY-'.strtoupper(Str::random(10)));

        return redirect()->route('customer.orders.index')
            ->with('status', 'Payment successful! Booking confirmed and slot locked. You can now download your official Tax Invoice.');
    }

    private function sendCustomerTemplateMail(JsrBooking $booking, BookingMailEvent $event): void
    {
        try {
            $rendered = app(CommunicationTemplateService::class)->renderSystemEvent($event, $booking);
            if ($rendered !== null && $booking->email) {
                Mail::to($booking->email)->send(new TemplatedBookingMail(
                    $booking,
                    $rendered['subject'],
                    $rendered['body_html']
                ));
            }
        } catch (\Throwable) {
            // Mail delivery fallback in dev/test
        }
    }
}
