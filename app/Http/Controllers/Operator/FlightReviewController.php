<?php

namespace App\Http\Controllers\Operator;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmFlightRequest;
use App\Http\Requests\ReviewFlightRequest;
use App\Models\FlightAssignment;
use App\Services\FlightEstimateService;
use App\Services\FlightWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FlightReviewController extends Controller
{
    private function authorizeAssignment(FlightAssignment $assignment): void
    {
        abort_unless(auth()->user()?->hasRole(UserRole::Operator->value) && auth()->user()->belongsToOperator($assignment->operator_id), 403);
        abort_if($assignment->expires_at->isPast(), 410, 'This operator assignment link has expired.');
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole(UserRole::Operator->value), 403);

        $operatorId = $request->user()->effectiveOperatorId();

        return view('public.flights.operator-index', [
            'assignments' => FlightAssignment::query()
                ->where('operator_id', $operatorId ?? 0)
                ->with('quotation.stops')
                ->latest()
                ->paginate(20),
        ]);
    }

    public function show(FlightAssignment $assignment, FlightEstimateService $estimates): View
    {
        $this->authorizeAssignment($assignment);
        $quotation = $assignment->quotation->load('revisions', 'service', 'stops', 'aircraftType', 'approvedRevision');
        $revision = $quotation->approvedRevision ?? $quotation->revisions->first();
        $aircraft = $estimates->catalog()->where('operator_id', $assignment->operator_id)->where('aircraft_type_id', $quotation->aircraft_type_id)->with('type')->get();
        $documents = DB::table('flight_documents')->whereIn('flight_revision_id', $quotation->revisions()->where('flight_assignment_id', $assignment->id)->pluck('id'))->get();

        return view('public.flights.operator', compact('assignment', 'quotation', 'revision', 'aircraft', 'documents'));
    }

    public function review(ReviewFlightRequest $request, FlightAssignment $assignment, FlightWorkflowService $workflow): RedirectResponse
    {
        $this->authorizeAssignment($assignment);
        DB::transaction(function () use ($request, $assignment, $workflow): void {
            $revision = $workflow->review($assignment, $request->validated());
            if ($revision) {
                foreach ($request->file('documents', []) as $file) {
                    $path = $file->store('flight-supporting', 'local');
                    abort_unless($path, 500, 'Unable to save supporting document.');
                    DB::table('flight_documents')->insert(['flight_revision_id' => $revision->id, 'path' => $path, 'name' => 'supporting-'.bin2hex(random_bytes(5)).'.'.$file->extension(), 'created_at' => now()]);
                }
            }
        });

        return redirect($assignment->reviewUrl())->with('status', 'Operator decision recorded.');
    }

    public function confirm(ConfirmFlightRequest $request, FlightAssignment $assignment, FlightWorkflowService $workflow): RedirectResponse
    {
        $this->authorizeAssignment($assignment);
        $workflow->confirm($assignment, $request->validated());

        return redirect($assignment->reviewUrl())->with('status', 'Operational confirmation recorded and customer documents queued.');
    }

    public function document(FlightAssignment $assignment, int $document): StreamedResponse
    {
        $this->authorizeAssignment($assignment);
        $file = DB::table('flight_documents')->join('flight_revisions', 'flight_revisions.id', '=', 'flight_documents.flight_revision_id')->where('flight_documents.id', $document)->where('flight_revisions.flight_assignment_id', $assignment->id)->select('flight_documents.*')->first();
        abort_unless($file, 404);

        return Storage::disk('local')->download($file->path, $file->name, ['X-Content-Type-Options' => 'nosniff']);
    }
}
