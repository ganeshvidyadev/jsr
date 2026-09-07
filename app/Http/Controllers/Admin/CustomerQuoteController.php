<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcceptCustomerQuoteRequest;
use App\Http\Requests\StoreCustomerQuoteRequest;
use App\Models\CustomerQuote;
use App\Models\CustomerQuoteOption;
use App\Services\BookingService;
use App\Services\QuotationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CustomerQuoteController extends Controller
{
    public function store(StoreCustomerQuoteRequest $request, QuotationService $service): RedirectResponse
    {
        $quote = $service->createCustomerQuote($request->validated(), $request->user());

        return redirect()->route('admin.customer-quotes.show', $quote)->with('status', 'Customer quotation created.');
    }

    public function show(CustomerQuote $customerQuote): View
    {
        $this->authorize('view', $customerQuote);

        return view('admin.customer-quotes.show', ['quote' => $customerQuote->load('charterRequest.customer', 'options.operatorQuote.aircraft')]);
    }

    public function publicShow(CustomerQuote $customerQuote): View
    {
        abort_if($customerQuote->valid_until->isPast(), 410, 'This quotation has expired.');

        return view('public.customer-quote', ['quote' => $customerQuote->load('charterRequest.customer', 'options.operatorQuote.aircraft.type')]);
    }

    public function accept(AcceptCustomerQuoteRequest $request, CustomerQuote $customerQuote, QuotationService $quotes, BookingService $bookings): RedirectResponse
    {
        $option = CustomerQuoteOption::query()->findOrFail($request->validated('option_id'));
        $selected = $quotes->accept($customerQuote, $option);
        $booking = $bookings->createFromAcceptedOption($selected);

        return redirect()->route('customer-quotes.accepted')->with('booking_number', $booking->booking_number);
    }

    public function accepted(): View
    {
        return view('public.quote-accepted');
    }
}
