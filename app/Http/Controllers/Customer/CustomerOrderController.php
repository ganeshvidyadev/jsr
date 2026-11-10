<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CharterRequest;
use App\Models\FlightQuotation;
use App\Models\PackageBooking;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $flightQuotations = FlightQuotation::query()
            ->where(function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->orWhere('email', $user->email);
            })
            ->with(['service', 'aircraft.type', 'payment', 'booking'])
            ->latest()
            ->get();

        $charterRequests = CharterRequest::query()
            ->whereHas('customer', function ($query) use ($user): void {
                $query->where('email', $user->email)
                    ->orWhere('user_id', $user->id);
            })
            ->with(['segments', 'customerQuotes'])
            ->latest()
            ->get();

        $packageBookings = PackageBooking::query()
            ->where(function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->orWhere('customer_email', $user->email);
            })
            ->with(['package', 'aircraft.type'])
            ->latest()
            ->get();

        return view('customer.orders.index', compact('flightQuotations', 'charterRequests', 'packageBookings', 'user'));
    }

    public function downloadFlightInvoice(Request $request, FlightQuotation $quotation): Response
    {
        $user = $request->user();

        // Ensure user is authorized to download this invoice
        if (! $user->isAdmin() && $quotation->user_id !== $user->id && $quotation->email !== $user->email) {
            abort(403, 'Unauthorized access to this booking invoice.');
        }

        abort_unless($quotation->payment?->paid_at && $quotation->booking, 404, 'Invoice is only available after payment has been verified.');

        $quotation->load('approvedRevision.aircraft.type', 'approvedRevision.assignment.operator', 'booking', 'payment', 'service');
        $kind = 'invoice';

        return Pdf::loadView('public.flights.document', compact('quotation', 'kind'))
            ->download($quotation->booking->number.'-invoice.pdf');
    }

    public function downloadPackageInvoice(Request $request, PackageBooking $booking): Response
    {
        $user = $request->user();

        if (! $user->isAdmin() && $booking->user_id !== $user->id && $booking->customer_email !== $user->email) {
            abort(403, 'Unauthorized access to this booking invoice.');
        }

        abort_unless($booking->isPaid(), 404, 'Invoice is only available after payment has been verified.');

        $booking->load(['package', 'operator', 'aircraft.type']);

        return Pdf::loadView('customer.orders.package-invoice', compact('booking'))
            ->download($booking->booking_number.'-invoice.pdf');
    }
}
