<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOperatorQuoteRequest;
use App\Services\QuotationService;
use Illuminate\Http\RedirectResponse;

class OperatorQuoteController extends Controller
{
    public function store(StoreOperatorQuoteRequest $request, QuotationService $service): RedirectResponse
    {
        $quote = $service->recordOperatorQuote($request->validated(), $request->user());

        return redirect()->route('admin.charter-requests.show', $quote->charter_request_id)->with('status', 'Operator quotation recorded.');
    }
}
