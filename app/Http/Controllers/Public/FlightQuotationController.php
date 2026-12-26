<?php

namespace App\Http\Controllers\Public;

use App\Enums\FlightStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\EstimateFlightRequest;
use App\Models\AviationService;
use App\Models\HelicopterPackage;
use App\Models\JsrBooking;
use App\Models\Location;
use App\Services\FlightEstimateService;
use App\Services\FlightPaymentService;
use App\Services\FlightWorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FlightQuotationController extends Controller
{
    public function create(Request $request, FlightEstimateService $estimates): View
    {
        return $this->form($request, $estimates);
    }

    private function form(Request $request, FlightEstimateService $estimates, ?JsrBooking $quotation = null): View
    {
        $services = AviationService::query()->where('is_active', true)->orderBy('name')->get();
        $selectedPackage = null;
        if (! $quotation && $request->filled('package')) {
            $selectedPackage = HelicopterPackage::query()
                ->where('is_active', true)
                ->where('slug', (string) $request->query('package'))
                ->first();
        }

        $stops = old('stops', $quotation?->stopList() ?? $this->prefilledStops($request, $selectedPackage));

        $preferredServiceId = old('aviation_service_id', $quotation?->aviation_service_id);
        if (! $preferredServiceId && $request->filled('service')) {
            $serviceNeedle = strtolower(trim((string) $request->query('service')));
            $matchedService = $services->first(fn (AviationService $service): bool => str_contains(strtolower($service->name), $serviceNeedle));
            $preferredServiceId = $matchedService?->id;
        }
        if (! $preferredServiceId && $selectedPackage) {
            $packageNeedle = match ($selectedPackage->package_type) {
                'chardham_yatra' => 'religious',
                'wedding_entry' => 'wedding',
                'travel' => 'corporate',
                default => 'point-to-point',
            };
            $matchedService = $services->first(fn (AviationService $service): bool => str_contains(strtolower($service->name), $packageNeedle));
            $preferredServiceId = $matchedService?->id;
        }

        return view('public.flights.create', [
            'quotation' => $quotation,
            'services' => $services,
            'stops' => count($stops) >= 2 ? array_values($stops) : array_pad(array_values($stops), 2, []),
            'preferredTypeId' => old('aircraft_type_id', $quotation?->aircraft_type_id ?? $estimates->typeForAircraft($request->integer('aircraft_id') ?: null)?->id),
            'preferredServiceId' => $preferredServiceId,
            'selectedPackage' => $selectedPackage,
            'googleMapsKey' => config('services.google.maps_key'),
        ]);
    }

    /**
     * Stops passed in the query string, e.g. from the home page planner (?stops[0][location_id]=1).
     *
     * @return list<array<string, mixed>>
     */
    private function prefilledStops(Request $request, ?HelicopterPackage $selectedPackage = null): array
    {
        $stops = [];
        foreach (array_slice((array) $request->query('stops', []), 0, 10) as $stop) {
            if (! is_array($stop)) {
                continue;
            }
            $location = isset($stop['location_id']) ? Location::query()->where('is_active', true)->find((int) $stop['location_id']) : null;
            $stops[] = $location
                ? ['location_id' => $location->id, 'name' => $location->name, 'source' => $location->location_type->value === 'airport' ? 'airport' : 'helipad', 'location_type' => $location->location_type->value === 'airport' || $location->landing_approved ? 'airport' : 'non-airport']
                : ['name' => (string) ($stop['name'] ?? '')];
        }

        if ($stops === [] && ($request->filled('origin') || $request->filled('destination'))) {
            $stops[] = ['name' => (string) $request->query('origin', '')];
            $stops[] = ['name' => (string) $request->query('destination', '')];
        }

        if ($stops === [] && $selectedPackage) {
            if ($selectedPackage->package_type === 'chardham_yatra') {
                $stops = [['name' => 'Dehradun'], ['name' => 'Kedarnath']];
            } elseif (! empty($selectedPackage->available_helipads[0])) {
                $stops = [['name' => (string) $selectedPackage->available_helipads[0]], ['name' => '']];
            }
        }

        return $stops;
    }

    public function modify(Request $request, JsrBooking $quotation, FlightEstimateService $estimates): View
    {
        abort_unless($quotation->status === FlightStatus::EstimateGenerated, 409, 'Only an unsubmitted estimate can be modified.');

        return $this->form($request, $estimates, $quotation);
    }

    public function store(EstimateFlightRequest $request, FlightWorkflowService $workflow): RedirectResponse
    {
        $quotation = $workflow->estimate($request->validated(), $request->user()?->id);

        return redirect($quotation->customerUrl());
    }

    public function show(JsrBooking $quotation): View
    {
        $quotation->load('service', 'stops', 'aircraftType', 'aircraft.type', 'aircraft.operator', 'revisions.aircraft.operator', 'approvedRevision.aircraft.type', 'approvedRevision.aircraft.operator', 'approvedRevision.assignment.operator', 'payment');
        $revision = $quotation->approvedRevision ?? $quotation->revisions->first();
        $documents = $quotation->approved_revision_id ? DB::table('flight_documents')->where('flight_revision_id', $quotation->approved_revision_id)->get() : collect();

        return view('public.flights.show', compact('quotation', 'revision', 'documents'));
    }

    public function submit(JsrBooking $quotation, FlightWorkflowService $workflow): RedirectResponse
    {
        $workflow->submit($quotation);

        return redirect($quotation->customerUrl())->with('status', 'Operator approval is pending. We will email your approved quotation.');
    }

    public function accept(Request $request, JsrBooking $quotation, FlightPaymentService $payments): RedirectResponse
    {
        $data = $request->validate(['revision_id' => ['required', 'integer']]);
        $payments->accept($quotation, (int) $data['revision_id']);

        return redirect($quotation->customerUrl());
    }

    public function verifyPayment(Request $request, JsrBooking $quotation, FlightPaymentService $payments): RedirectResponse
    {
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:120'],
            'razorpay_payment_id' => ['required', 'string', 'max:120'],
            'razorpay_signature' => ['required', 'string', 'max:256'],
        ]);

        $payments->verifyCheckout(
            $quotation,
            $data['razorpay_order_id'],
            $data['razorpay_payment_id'],
            $data['razorpay_signature'],
        );

        return redirect($quotation->customerUrl())
            ->with('status', 'Payment verified! Your booking has been forwarded to the operator for final dispatch confirmation.');
    }

    public function reject(Request $request, JsrBooking $quotation, FlightWorkflowService $workflow): RedirectResponse
    {
        $data = $request->validate(['revision_id' => ['required', 'integer'], 'reason' => ['required', 'string', 'max:2000']]);
        $workflow->rejectCustomer($quotation, (int) $data['revision_id'], $data['reason']);

        return redirect($quotation->customerUrl());
    }

    public function document(Request $request, JsrBooking $quotation, string $kind, FlightWorkflowService $workflow): Response
    {
        abort_unless(in_array($kind, ['receipt', 'invoice', 'package'], true), 404);
        abort_unless($quotation->payment?->paid_at && $quotation->booking_number, 404);
        abort_if($kind === 'package' && $quotation->status !== FlightStatus::BookingConfirmed, 409, 'Final operational confirmation is required.');
        $quotation->load('stops', 'approvedRevision.aircraft.type', 'approvedRevision.assignment.operator', 'payment', 'service');
        $workflow->audit($quotation, 'document-downloaded', 'customer', $kind);

        return Pdf::loadView('public.flights.document', compact('quotation', 'kind'))->download($quotation->booking_number.'-'.$kind.'.pdf');
    }

    public function supporting(JsrBooking $quotation, int $document): StreamedResponse
    {
        $file = DB::table('flight_documents')->where('id', $document)->where('flight_revision_id', $quotation->approved_revision_id)->first();
        abort_unless($file, 404);

        return Storage::disk('local')->download($file->path, $file->name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function index(Request $request): View
    {
        return view('public.flights.index', ['quotations' => JsrBooking::query()->with('stops')->where('user_id', $request->user()->id)->latest()->paginate(20)]);
    }
}
