<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CharterRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCharterRequestStatusRequest;
use App\Models\CharterRequest;
use App\Services\CharterRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CharterRequestController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', CharterRequest::class);
        $requests = CharterRequest::query()->with('customer', 'segments')->when(request('status'), fn ($query, $status) => $query->where('status', $status))->latest('submitted_at')->paginate(20)->withQueryString();

        return view('admin.charter-requests.index', compact('requests'));
    }

    public function show(CharterRequest $charterRequest): View
    {
        $this->authorize('view', $charterRequest);

        return view('admin.charter-requests.show', ['charterRequest' => $charterRequest->load('customer', 'segments', 'statusHistories.changedBy'), 'statuses' => CharterRequestStatus::cases()]);
    }

    public function updateStatus(UpdateCharterRequestStatusRequest $request, CharterRequest $charterRequest, CharterRequestService $service): RedirectResponse
    {
        $service->transition($charterRequest, CharterRequestStatus::from($request->validated('status')), $request->user(), $request->validated('notes'));

        return back()->with('status', 'Charter request status updated.');
    }
}
