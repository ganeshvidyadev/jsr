<?php

namespace App\Http\Controllers\Public;

use App\Enums\FlightStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\EstimateFlightRequest;
use App\Models\AviationService;
use App\Models\FlightQuotation;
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
    public function create(FlightEstimateService $estimates): View
    {
        return $this->form($estimates);
    }

    private function form(FlightEstimateService $estimates, ?FlightQuotation $quotation = null): View
    {
        return view('public.flights.create', ['quotation' => $quotation, 'services' => AviationService::query()->where('is_active', true)->orderBy('name')->get(), 'aircraft' => $estimates->catalog()->with('type', 'services')->get(), 'locations' => Location::query()->where('is_active', true)->whereNotNull('latitude')->whereNotNull('longitude')->orderBy('name')->get()]);
    }

    public function modify(FlightQuotation $quotation, FlightEstimateService $estimates): View
    {
        abort_unless($quotation->status === FlightStatus::EstimateGenerated, 409, 'Only an unsubmitted estimate can be modified.');

        return $this->form($estimates, $quotation);
    }

    public function store(EstimateFlightRequest $request, FlightWorkflowService $workflow): RedirectResponse
    {
        $quotation = $workflow->estimate($request->validated(), $request->user()?->id);

        return redirect($quotation->customerUrl());
    }

    public function show(FlightQuotation $quotation): View
    {
        $quotation->load('service', 'aircraft.type', 'revisions', 'approvedRevision.aircraft.type', 'approvedRevision.assignment.operator', 'payment', 'booking');
        $revision = $quotation->approvedRevision ?? $quotation->revisions->first();
        $documents = $quotation->approved_revision_id ? DB::table('flight_documents')->where('flight_revision_id', $quotation->approved_revision_id)->get() : collect();

        return view('public.flights.show', compact('quotation', 'revision', 'documents'));
    }

    public function submit(FlightQuotation $quotation, FlightWorkflowService $workflow): RedirectResponse
    {
        $workflow->submit($quotation);

        return redirect($quotation->customerUrl())->with('status', 'Operator approval is pending. We will email your approved quotation.');
    }

    public function accept(Request $request, FlightQuotation $quotation, FlightPaymentService $payments): RedirectResponse
    {
        $data = $request->validate(['revision_id' => ['required', 'integer']]);
        $payments->accept($quotation, (int) $data['revision_id']);

        return redirect($quotation->customerUrl());
    }

    public function reject(Request $request, FlightQuotation $quotation, FlightWorkflowService $workflow): RedirectResponse
    {
        $data = $request->validate(['revision_id' => ['required', 'integer'], 'reason' => ['required', 'string', 'max:2000']]);
        $workflow->rejectCustomer($quotation, (int) $data['revision_id'], $data['reason']);

        return redirect($quotation->customerUrl());
    }

    public function document(Request $request, FlightQuotation $quotation, string $kind, FlightWorkflowService $workflow): Response
    {
        abort_unless(in_array($kind, ['receipt', 'invoice', 'package'], true), 404);
        abort_unless($quotation->payment?->paid_at && $quotation->booking, 404);
        abort_if($kind === 'package' && $quotation->status !== FlightStatus::BookingConfirmed, 409, 'Final operational confirmation is required.');
        $quotation->load('approvedRevision.aircraft.type', 'approvedRevision.assignment.operator', 'booking', 'payment', 'service');
        $workflow->audit($quotation, 'document-downloaded', 'customer', $kind);

        return Pdf::loadView('public.flights.document', compact('quotation', 'kind'))->download($quotation->booking->number.'-'.$kind.'.pdf');
    }

    public function supporting(FlightQuotation $quotation, int $document): StreamedResponse
    {
        $file = DB::table('flight_documents')->where('id', $document)->where('flight_revision_id', $quotation->approved_revision_id)->first();
        abort_unless($file, 404);

        return Storage::disk('local')->download($file->path, $file->name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function index(Request $request): View
    {
        return view('public.flights.index', ['quotations' => FlightQuotation::query()->where('user_id', $request->user()->id)->latest()->paginate(20)]);
    }
}
