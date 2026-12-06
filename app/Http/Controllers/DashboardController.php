<?php

namespace App\Http\Controllers;

use App\Enums\BookingType;
use App\Enums\FlightStatus;
use App\Enums\OperatorStatus;
use App\Models\Aircraft;
use App\Models\Customer;
use App\Models\JsrBooking;
use App\Models\Operator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $bookingsCount = JsrBooking::count();
        $todayBookings = JsrBooking::whereDate('created_at', today())->count();
        $packageBookingsCount = JsrBooking::where('booking_type', BookingType::Package)->count();
        $awaitingOperator = JsrBooking::where('status', FlightStatus::OperatorApprovalPending)->count();
        $customerApprovalPending = JsrBooking::whereIn('status', [FlightStatus::CustomerApprovalPending, FlightStatus::PaymentPending])->count();
        $operationalConfirmationPending = JsrBooking::where('status', FlightStatus::OperationalConfirmationPending)->count();
        $confirmedFlights = JsrBooking::whereIn('status', [FlightStatus::BookingConfirmed, FlightStatus::FlightDispatched])->count();
        $operatorsCount = Operator::count();
        $verifiedOperatorsCount = Operator::where('status', OperatorStatus::Verified)->count();
        $aircraftCount = Aircraft::count();
        $customersCount = Customer::count();

        $recentBookings = JsrBooking::with(['stops', 'service', 'package', 'aircraftType', 'aircraft.type', 'payment'])
            ->latest()
            ->take(8)
            ->get();

        return view('dashboard', compact(
            'bookingsCount',
            'todayBookings',
            'packageBookingsCount',
            'awaitingOperator',
            'customerApprovalPending',
            'operationalConfirmationPending',
            'confirmedFlights',
            'operatorsCount',
            'verifiedOperatorsCount',
            'aircraftCount',
            'customersCount',
            'recentBookings',
        ));
    }
}
