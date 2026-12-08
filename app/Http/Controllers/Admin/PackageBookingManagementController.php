<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FlightStatus;
use App\Http\Controllers\Controller;
use App\Mail\CustomerPackageBookingApprovedMail;
use App\Models\JsrBooking;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class PackageBookingManagementController extends Controller
{
    public function show(Request $request, JsrBooking $booking): View
    {
        $this->authorizePackageBooking($request->user(), $booking);
        $booking->load(['package', 'stops', 'aircraft.type', 'operator', 'user']);

        return view('admin.packages.bookings.show', [
            'booking' => $booking,
            'isSuperAdmin' => $request->user()->isSuperAdmin(),
        ]);
    }

    public function approve(Request $request, JsrBooking $booking): RedirectResponse
    {
        $this->authorizePackageBooking($request->user(), $booking);

        $booking->update([
            'status' => FlightStatus::PaymentPending,
            'vendor_notes' => $request->input('vendor_notes', 'Slot confirmed by flight dispatch.'),
        ]);

        $paymentUrl = route('packages.confirmation', $booking);
        try {
            Mail::to($booking->email)->send(new CustomerPackageBookingApprovedMail($booking, $paymentUrl));
        } catch (\Throwable $exception) {
            report($exception);
        }

        return redirect()->route('admin.package-bookings.show', $booking)
            ->with('status', 'Booking slot approved! Payment link dispatched to customer email ('.$booking->email.').');
    }

    public function reject(Request $request, JsrBooking $booking): RedirectResponse
    {
        $this->authorizePackageBooking($request->user(), $booking);

        $booking->update([
            'status' => FlightStatus::OperatorRejected,
            'vendor_notes' => $request->input('vendor_notes', 'Slot unavailable on requested date/time.'),
        ]);

        return redirect()->route('admin.package-bookings.show', $booking)
            ->with('status', 'Booking has been declined.');
    }

    public function confirmSlot(Request $request, JsrBooking $booking): RedirectResponse
    {
        $this->authorizePackageBooking($request->user(), $booking);

        $booking->update([
            'status' => FlightStatus::FlightDispatched,
            'confirmed_at' => now(),
            'vendor_notes' => $request->input('vendor_notes', 'Flight crew and aircraft assigned. Ready for departure.'),
        ]);

        return redirect()->route('admin.package-bookings.show', $booking)
            ->with('status', 'Flight confirmed and dispatched.');
    }

    private function authorizePackageBooking(User $user, JsrBooking $booking): void
    {
        abort_unless($booking->isPackage(), 404);
        abort_unless($user->isVendor() || $user->isAdmin() || $user->isSuperAdmin() || $user->isSales(), 403);
        if ($user->isVendor() && $booking->operator_id !== $user->effectiveOperatorId()) {
            abort(403, 'Unauthorized to manage this operator booking.');
        }
    }
}
