<?php

namespace App\Http\Controllers\Customer;

use App\Enums\BookingType;
use App\Http\Controllers\Controller;
use App\Models\JsrBooking;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $bookings = JsrBooking::query()
            ->where(function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->orWhere('email', $user->email);
            })
            ->with(['stops', 'service', 'package', 'aircraftType', 'aircraft.type', 'payment'])
            ->latest()
            ->get();

        return view('customer.orders.index', [
            'flightQuotations' => $bookings->where('booking_type', BookingType::Quotation)->values(),
            'packageBookings' => $bookings->where('booking_type', BookingType::Package)->values(),
            'user' => $user,
        ]);
    }

    public function downloadFlightInvoice(Request $request, JsrBooking $quotation): Response
    {
        $this->authorizeOwner($request->user(), $quotation);
        abort_unless($quotation->payment?->paid_at && $quotation->booking_number, 404, 'Invoice is only available after payment has been verified.');

        $quotation->load('stops', 'approvedRevision.aircraft.type', 'approvedRevision.assignment.operator', 'payment', 'service');
        $kind = 'invoice';

        return Pdf::loadView('public.flights.document', compact('quotation', 'kind'))
            ->download($quotation->booking_number.'-invoice.pdf');
    }

    public function downloadPackageInvoice(Request $request, JsrBooking $booking): Response
    {
        abort_unless($booking->isPackage(), 404);
        $this->authorizeOwner($request->user(), $booking);
        abort_unless($booking->isPaid(), 404, 'Invoice is only available after payment has been verified.');

        $booking->load(['package', 'stops', 'operator', 'aircraft.type']);

        return Pdf::loadView('customer.orders.package-invoice', compact('booking'))
            ->download($booking->booking_number.'-invoice.pdf');
    }

    private function authorizeOwner(User $user, JsrBooking $booking): void
    {
        if (! $user->isAdmin() && ! $user->isSuperAdmin() && $booking->user_id !== $user->id && $booking->email !== $user->email) {
            abort(403, 'Unauthorized access to this booking invoice.');
        }
    }
}
