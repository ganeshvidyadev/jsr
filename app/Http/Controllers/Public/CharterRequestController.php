<?php

namespace App\Http\Controllers\Public;

use App\Enums\CharterPurpose;
use App\Enums\CustomerType;
use App\Enums\TripType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCharterRequestRequest;
use App\Services\CharterRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CharterRequestController extends Controller
{
    public function create(): View
    {
        return view('public.charter-request', ['customerTypes' => CustomerType::cases(), 'tripTypes' => TripType::cases(), 'purposes' => CharterPurpose::cases()]);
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
