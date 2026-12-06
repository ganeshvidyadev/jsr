<?php

namespace App\Http\Controllers\Public;

use App\Enums\CharterPurpose;
use App\Enums\CustomerType;
use App\Enums\TripType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCharterRequestRequest;
use App\Services\CharterRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CharterRequestController extends Controller
{
    public function create(Request $request): View
    {
        $prefill = $request->validate([
            'origin' => ['nullable', 'string', 'max:150'],
            'destination' => ['nullable', 'string', 'max:150'],
            'origin_location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'destination_location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'departure_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'passengers' => ['nullable', 'integer', 'between:1,20'],
        ]);

        return view('public.charter-request', ['customerTypes' => CustomerType::cases(), 'tripTypes' => TripType::cases(), 'purposes' => CharterPurpose::cases(), 'prefill' => $prefill]);
    }

    public function store(StoreCharterRequestRequest $request, CharterRequestService $service): RedirectResponse
    {
        $charterRequest = $service->create($request->validated());

        return redirect()->route('charter-request.thank-you')->with('request_number', $charterRequest->request_number);
    }

    public function thankYou(): View
    {
        return view('public.thank-you');
    }
}
