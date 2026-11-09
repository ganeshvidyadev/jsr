<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\FlightStatus;
use App\Enums\OperatorStatus;
use App\Models\Aircraft;
use App\Models\Booking;
use App\Models\CharterRequest;
use App\Models\Customer;
use App\Models\FlightBooking;
use App\Models\FlightQuotation;
use App\Models\Operator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $charterRequestsCount = CharterRequest::count();
        $todayCharterRequests = CharterRequest::whereDate('created_at', today())->count();
        $flightQuotationsCount = FlightQuotation::count();
        $awaitingOperator = FlightQuotation::where('status', FlightStatus::OperatorApprovalPending)->count();
        $customerApprovalPending = FlightQuotation::where('status', FlightStatus::CustomerApprovalPending)->count();
        $operationalConfirmationPending = FlightQuotation::where('status', FlightStatus::OperationalConfirmationPending)->count();
        $confirmedFlights = FlightBooking::where('status', FlightStatus::BookingConfirmed)->count() + Booking::where('status', BookingStatus::Confirmed)->count();
        $operatorsCount = Operator::count();
        $verifiedOperatorsCount = Operator::where('status', OperatorStatus::Verified)->count();
        $aircraftCount = Aircraft::count();
        $customersCount = Customer::count();

        $recentCharterRequests = CharterRequest::with(['customer', 'segments'])
            ->latest('submitted_at')
            ->take(6)
            ->get();

        $recentFlightQuotations = FlightQuotation::with(['service', 'aircraft.type', 'approvedRevision.assignment.operator', 'booking', 'payment'])
            ->latest()
            ->take(6)
            ->get();

        return view('dashboard', compact(
            'charterRequestsCount',
            'todayCharterRequests',
            'flightQuotationsCount',
            'awaitingOperator',
            'customerApprovalPending',
            'operationalConfirmationPending',
            'confirmedFlights',
            'operatorsCount',
            'verifiedOperatorsCount',
            'aircraftCount',
            'customersCount',
            'recentCharterRequests',
            'recentFlightQuotations'
        ));
    }
}
