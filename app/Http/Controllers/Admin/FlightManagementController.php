<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingType;
use App\Enums\FlightStatus;
use App\Enums\OperatorUserRole;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConfigureFlightRequest;
use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\AviationService;
use App\Models\JsrBooking;
use App\Models\Location;
use App\Models\Operator;
use App\Models\User;
use App\Services\FlightDeliveryService;
use App\Services\FlightPaymentService;
use App\Services\FlightWorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FlightManagementController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $canManageQuotations = $user->can('charter-requests.manage');
        $canManagePackages = $user->isVendor() || $user->isAdmin() || $user->isSuperAdmin() || $user->isSales();
        abort_unless($canManageQuotations || $canManagePackages, 403);

        $filters = $request->validate([
            'type' => ['nullable', Rule::enum(BookingType::class)],
            'status' => ['nullable', Rule::enum(FlightStatus::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $bookings = JsrBooking::query()
            ->with('stops', 'service', 'package', 'aircraftType', 'aircraft.type', 'payment')
            ->when(! $canManageQuotations, fn ($query) => $query->where('booking_type', BookingType::Package))
            ->when($user->isVendor() && ! $canManageQuotations, fn ($query) => $query->where('operator_id', $user->effectiveOperatorId() ?? 0))
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('booking_type', $type))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($inner) => $inner
                ->where('reference', 'like', '%'.$search.'%')
                ->orWhere('booking_number', 'like', '%'.$search.'%')
                ->orWhere('customer_name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')
                ->orWhere('mobile', 'like', '%'.$search.'%')))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.flights.index', [
            'bookings' => $bookings,
            'canManageQuotations' => $canManageQuotations,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    public function show(Request $request, JsrBooking $quotation): View|RedirectResponse
    {
        if ($quotation->isPackage()) {
            return redirect()->route('admin.package-bookings.show', $quotation);
        }
        abort_unless($request->user()->can('charter-requests.manage'), 403);
        $quotation->load('service', 'stops', 'aircraftType', 'revisions.assignment.operator', 'assignments.operator', 'approvedRevision', 'payment', 'operator', 'markedPaidBy', 'vendorPaidBy');
        $events = DB::table('flight_events')->where('jsr_booking_id', $quotation->id)->orderBy('id')->get();
        $deliveries = DB::table('flight_deliveries')->where('jsr_booking_id', $quotation->id)->orderBy('id')->get();
        $operators = Operator::query()
            ->where('status', 'verified')
            ->where(fn ($query) => $query->whereNotNull('user_id')->orWhereHas('users'))
            ->get();

        $quoteOperators = Operator::query()
            ->where('status', 'verified')
            ->with(['aircraft' => fn ($query) => $query->where('status', 'active')->with('type')])
            ->orderBy('company_name')
            ->get();

        return view('admin.flights.show', compact('quotation', 'events', 'deliveries', 'operators', 'quoteOperators'));
    }

    public function previewEmail(Request $request, JsrBooking $quotation, int $delivery, FlightDeliveryService $emails): Response
    {
        abort_unless($request->user()->can('charter-requests.manage'), 403);
        $delivery = DB::table('flight_deliveries')->where('jsr_booking_id', $quotation->id)->where('id', $delivery)->first();
        abort_unless($delivery, 404);

        return response()->view('public.flights.email', $emails->viewData($delivery))
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Content-Type-Options', 'nosniff');
    }

    public function setup(Request $request): View
    {
        abort_unless($request->user()->can('pricing.override'), 403);

        return view('admin.flights.setup', ['settings' => DB::table('flight_settings')->pluck('value', 'key'), 'aircraft' => Aircraft::query()->with('type', 'services')->get(), 'aircraftTypes' => AircraftType::query()->withCount('aircraft')->orderBy('name')->get(), 'services' => AviationService::query()->orderBy('name')->get(), 'locations' => Location::query()->where('is_active', true)->get(), 'operators' => Operator::query()->get()]);
    }

    public function settings(ConfigureFlightRequest $request, FlightWorkflowService $workflow): RedirectResponse
    {
        DB::transaction(function () use ($request, $workflow): void {
            foreach ($request->validated() as $key => $value) {
                if ($key === 'charges') {
                    foreach ($value as $code => $amount) {
                        DB::table('flight_settings')->updateOrInsert(['key' => 'charge_'.$code], ['value' => $amount]);
                    }
                } else {
                    DB::table('flight_settings')->updateOrInsert(['key' => $key], ['value' => $value]);
                }
            }
            $workflow->audit(null, 'charge-settings-updated', 'admin', 'Company, policies, tax and estimated charges updated');
        });

        return back()->with('status', 'Quotation settings saved.');
    }

    public function aircraft(Request $request, Aircraft $aircraft, FlightWorkflowService $workflow): RedirectResponse
    {
        abort_unless($request->user()->can('aircraft.manage'), 403);
        $data = $request->validate(['hourly_price' => ['required', 'decimal:0,2', 'gt:0', 'max:99999999'], 'minimum_hours' => ['required', 'numeric', 'between:0,1000'], 'maximum_passenger_weight_kg' => ['required', 'numeric', 'between:1,10000'], 'maximum_baggage_kg' => ['required', 'numeric', 'between:0,10000'], 'cruise_speed_kmh' => ['required', 'integer', 'between:1,1000'], 'base_location_id' => ['required', 'integer', 'exists:locations,id'], 'service_ids' => ['required', 'array'], 'service_ids.*' => ['integer', 'exists:aviation_services,id'], 'image_url' => ['nullable', 'url:https', 'max:2000']]);
        DB::transaction(function () use ($data, $aircraft, $workflow): void {
            $aircraft->forceFill(collect($data)->except(['service_ids', 'image_url'])->all());
            $aircraft->images = empty($data['image_url']) ? [] : [$data['image_url']];
            $aircraft->save();
            $aircraft->services()->sync($data['service_ids']);
            $workflow->audit(null, 'aircraft-pricing-updated', 'admin', 'Aircraft '.$aircraft->id);
        });

        return back()->with('status', 'Aircraft quotation settings saved.');
    }

    /**
     * Update the seat capacity and range that drive automatic helicopter type selection.
     */
    public function aircraftType(Request $request, AircraftType $aircraftType, FlightWorkflowService $workflow): RedirectResponse
    {
        abort_unless($request->user()->can('aircraft.manage'), 403);
        $data = $request->validate(['seat_capacity' => ['required', 'integer', 'between:1,100'], 'max_range_km' => ['required', 'integer', 'between:1,10000'], 'is_active' => ['required', 'boolean']]);
        DB::transaction(function () use ($data, $aircraftType, $workflow): void {
            $aircraftType->update($data);
            $workflow->audit(null, 'aircraft-type-updated', 'admin', 'Aircraft type '.$aircraftType->id);
        });

        return back()->with('status', $aircraftType->name.' capacity saved.');
    }

    public function service(Request $request, FlightWorkflowService $workflow): RedirectResponse
    {
        abort_unless($request->user()->can('aircraft.manage'), 403);
        $data = $request->validate(['service_id' => ['nullable', 'integer', 'exists:aviation_services,id'], 'name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:5000'], 'is_active' => ['required', 'boolean']]);
        DB::transaction(function () use ($data, $workflow): void {
            $service = isset($data['service_id']) ? AviationService::query()->findOrFail($data['service_id']) : new AviationService;
            $service->fill(collect($data)->except('service_id')->all())->save();
            $workflow->audit(null, 'service-updated', 'admin', 'Service '.$service->id);
        });

        return back()->with('status', 'Aviation service saved.');
    }

    public function location(Request $request, Location $location, FlightWorkflowService $workflow): RedirectResponse
    {
        abort_unless($request->user()->can('locations.manage'), 403);
        $data = $request->validate(['place_id' => ['nullable', 'string', 'max:255'], 'formatted_address' => ['required', 'string', 'max:2000'], 'landing_approved' => ['required', 'boolean']]);
        DB::transaction(function () use ($data, $location, $workflow): void {
            $location->forceFill($data)->save();
            $workflow->audit(null, 'location-approval-updated', 'admin', 'Location '.$location->id.' approved helipad: '.(int) $data['landing_approved']);
        });

        return back()->with('status', 'Location details saved. Individual non-airport sites still require operator approval.');
    }

    public function operatorAccount(Request $request, Operator $operator, FlightWorkflowService $workflow): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage') && $request->user()->can('operators.manage'), 403);
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:255'], 'password' => ['nullable', 'string', 'min:12', 'max:255']]);
        DB::transaction(function () use ($data, $operator, $workflow): void {
            $user = User::query()->where('email', $data['email'])->first();
            if ($user) {
                abort_unless($user->hasRole(UserRole::Operator->value), 422, 'Existing account must already have the operator role.');
                abort_if($user->effectiveOperatorId() && $user->effectiveOperatorId() !== $operator->id, 422, 'This account belongs to another operator.');
                $user->forceFill(['operator_id' => $operator->id, 'operator_role' => $user->operator_role ?? OperatorUserRole::Admin->value])->save();
            } else {
                abort_if(empty($data['password']), 422, 'A password of at least 12 characters is required for a new operator account.');
                $user = User::query()->create([
                    'name' => $operator->contact_person,
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'operator_id' => $operator->id,
                    'operator_role' => OperatorUserRole::Admin->value,
                ]);
                $user->assignRole(UserRole::Operator->value);
            }
            if (! $operator->user_id) {
                $operator->forceFill(['user_id' => $user->id])->save();
            }
            $workflow->audit(null, 'operator-account-linked', 'admin', 'Operator '.$operator->id.' to user '.$user->id);
        });

        return back()->with('status', 'Operator portal account linked. Supply new account credentials securely to the operator.');
    }

    public function assign(Request $request, JsrBooking $quotation, FlightWorkflowService $workflow): RedirectResponse
    {
        abort_unless($request->user()->can('charter-requests.manage'), 403);
        $data = $request->validate(['operator_id' => ['required', 'integer', 'exists:operators,id']]);
        $workflow->assign($quotation, Operator::query()->findOrFail($data['operator_id']));

        return back()->with('status', 'Operator assigned and review email queued.');
    }

    public function acceptOnBehalfOfOperator(Request $request, JsrBooking $quotation, FlightWorkflowService $workflow): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->isSuperAdmin() || $user->isAdmin() || $user->isSales()) && $user->can('charter-requests.manage'),
            403
        );

        $data = $request->validate([
            'operator_id' => ['required', 'integer', 'exists:operators,id'],
            'aircraft_id' => ['required', 'integer', 'exists:aircraft,id'],
            'hourly_price' => ['required', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'flight_hours' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'ferry_hours' => ['required', 'numeric', 'between:0,1000'],
            'availability_confirmed' => ['accepted'],
            'valid_until' => ['required', 'date', 'after:now', 'before:'.$quotation->departure_at->toDateTimeString()],
            'charges' => ['required', 'array:positioning,landing,airport_handling,ground_handling,crew,waiting,permission,brokerage,other,tax'],
            'charges.*' => ['required', 'decimal:0,2', 'min:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $operator = Operator::query()->findOrFail($data['operator_id']);
        $actorRole = $user->isSuperAdmin() ? 'super-admin' : ($user->isAdmin() ? 'admin' : 'sales');

        $workflow->reviewOnBehalf($quotation, $operator, $data, $actorRole);

        return back()->with('status', 'Quotation accepted and updated on behalf of '.$operator->company_name.'. Customer approval email queued.');
    }

    public function markPaymentDone(Request $request, JsrBooking $quotation, FlightPaymentService $payments): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->isSuperAdmin() || $user->isAdmin()), 403, 'Only Admin or Super Admin can mark payment done.');

        $data = $request->validate([
            'payment_method' => ['required', 'string', Rule::in(['bank_transfer', 'upi', 'cheque', 'cash', 'card', 'other'])],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'payment_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $payments->markPaymentDone($quotation, $user, $data);

        return back()->with('status', 'Customer payment marked as done. You can now proceed with Payment to Vendor below.');
    }

    public function recordVendorPayment(Request $request, JsrBooking $quotation, FlightPaymentService $payments): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->isSuperAdmin() || $user->isAdmin()), 403, 'Only Admin or Super Admin can record vendor payment.');

        $data = $request->validate([
            'vendor_paid_amount' => ['required', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'vendor_payment_method' => ['required', 'string', Rule::in(['bank_transfer', 'upi', 'cheque', 'cash', 'other'])],
            'vendor_payment_reference' => ['nullable', 'string', 'max:120'],
            'vendor_payment_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $payments->recordVendorPayment($quotation, $user, $data);

        return back()->with('status', 'Vendor payment recorded. Booking confirmation email sent to vendor and PDF Tax Invoice (JSR AVIATION PRIVATE LIMITED) sent to customer.');
    }

    public function downloadInvoice(Request $request, JsrBooking $quotation): Response
    {
        $user = $request->user();
        abort_unless($user && ($user->isSuperAdmin() || $user->isAdmin() || $user->can('invoices.manage')), 403);
        abort_unless($quotation->isPaid() && $quotation->booking_number, 404, 'Invoice is only available after payment is completed.');

        $quotation->load('stops', 'approvedRevision.aircraft.type', 'approvedRevision.assignment.operator', 'payment', 'service');
        $kind = 'invoice';

        return Pdf::loadView('public.flights.document', compact('quotation', 'kind'))
            ->download(($quotation->invoice_number ?: $quotation->booking_number).'-invoice.pdf');
    }

    public function cancel(Request $request, JsrBooking $quotation, FlightWorkflowService $workflow): RedirectResponse
    {
        abort_unless($request->user()->can('bookings.manage'), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $workflow->cancel($quotation, $data['reason']);

        return back()->with('status', 'Request cancelled. Any refund must be requested separately.');
    }

    public function refund(Request $request, JsrBooking $quotation, FlightPaymentService $payments): RedirectResponse
    {
        abort_unless($request->user()->can('refunds.manage'), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $payments->refund($quotation, $data['reason']);

        return back()->with('status', 'Full refund requested; awaiting gateway verification.');
    }

    public function reconcile(Request $request, JsrBooking $quotation, FlightPaymentService $payments): RedirectResponse
    {
        abort_unless($request->user()->can('payments.manage'), 403);
        $data = $request->validate(['gateway_order_id' => ['required', 'string', 'regex:/^order_[a-zA-Z0-9]+$/']]);
        abort_unless($quotation->payment, 404);
        $payments->reconcileOrder($quotation->payment, $data['gateway_order_id']);

        return back()->with('status', 'Gateway order verified and linked.');
    }

    public function resend(Request $request, JsrBooking $quotation, FlightWorkflowService $workflow): RedirectResponse
    {
        abort_unless($request->user()->can('documents.manage'), 403);
        $data = $request->validate(['delivery_id' => ['required', 'integer']]);
        DB::transaction(function () use ($quotation, $data, $workflow): void {
            $delivery = DB::table('flight_deliveries')->where('jsr_booking_id', $quotation->id)->where('id', $data['delivery_id'])->first();
            abort_unless($delivery, 404);
            if ($delivery->flight_assignment_id) {
                $quotation->assignments()->whereKey($delivery->flight_assignment_id)->update(['expires_at' => now()->addDays(7)]);
            }
            DB::table('flight_deliveries')->where('id', $delivery->id)->update(['sent_at' => null, 'available_at' => now(), 'last_error' => null]);
            $workflow->audit($quotation, 'email-resend-requested', 'admin', 'Delivery '.$delivery->id);
        });

        return back()->with('status', 'Email queued for delivery.');
    }
}
