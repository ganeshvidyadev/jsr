<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\CustomerPackageBookingApprovedMail;
use App\Models\PackageBooking;
use App\Services\MarginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class PackageBookingManagementController extends Controller
{
    public function __construct(
        protected MarginService $marginService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = PackageBooking::query()
            ->with(['package', 'aircraft', 'operator', 'user'])
            ->latest();

        // If Helicopter Vendor, scope strictly to their assigned operator's orders
        if ($user->isVendor()) {
            $operator = $user->operator;
            $operatorId = $operator ? $operator->id : 0;
            $query->where('operator_id', $operatorId);
        }

        $bookings = $query->paginate(20)->withQueryString();

        return view('admin.packages.bookings.index', [
            'bookings' => $bookings,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    public function show(Request $request, PackageBooking $booking): View
    {
        $user = $request->user();

        if ($user->isVendor() && $user->operator_id && $booking->operator_id !== $user->operator_id) {
            abort(403, 'Unauthorized to view this operator booking.');
        }

        $booking->load(['package', 'aircraft.type', 'operator', 'user']);

        return view('admin.packages.bookings.show', [
            'booking' => $booking,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    public function approve(Request $request, PackageBooking $booking): RedirectResponse
    {
        $user = $request->user();

        if ($user->isVendor() && $user->operator_id && $booking->operator_id !== $user->operator_id) {
            abort(403, 'Unauthorized.');
        }

        $booking->update([
            'status' => 'approved_awaiting_payment',
            'vendor_notes' => $request->input('vendor_notes', 'Slot confirmed by flight dispatch.'),
        ]);

        // Send approval and payment link to customer
        $paymentUrl = route('packages.confirmation', $booking);
        try {
            Mail::to($booking->customer_email)->send(new CustomerPackageBookingApprovedMail($booking, $paymentUrl));
        } catch (\Throwable) {
            // Mail fallback
        }

        return redirect()->route('admin.package-bookings.show', $booking)
            ->with('status', 'Booking slot approved! Payment link dispatched to customer email ('.$booking->customer_email.').');
    }

    public function reject(Request $request, PackageBooking $booking): RedirectResponse
    {
        $booking->update([
            'status' => 'rejected',
            'vendor_notes' => $request->input('vendor_notes', 'Slot unavailable on requested date/time.'),
        ]);

        return redirect()->route('admin.package-bookings.show', $booking)
            ->with('status', 'Booking has been declined.');
    }

    public function confirmSlot(Request $request, PackageBooking $booking): RedirectResponse
    {
        $booking->update([
            'status' => 'flight_dispatched',
            'vendor_notes' => $request->input('vendor_notes', 'Flight crew and aircraft assigned. Ready for departure.'),
        ]);

        return redirect()->route('admin.package-bookings.show', $booking)
            ->with('status', 'Flight confirmed and dispatched.');
    }
}
