<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MarginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarginSettingController extends Controller
{
    public function __construct(
        private readonly MarginService $marginService
    ) {}

    public function edit(Request $request): View
    {
        // Enforce: only Super Admin can set profit margin
        abort_unless($request->user()->isSuperAdmin(), 403, 'Only Super Admin can access and configure profit margins.');

        $marginType = $this->marginService->getMarginType();
        $marginValue = $this->marginService->getMarginValue();

        return view('admin.margins.edit', compact('marginType', 'marginValue'));
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403, 'Only Super Admin can access and configure profit margins.');

        $validated = $request->validate([
            'broker_margin_type' => ['required', 'string', 'in:percent,fixed'],
            'broker_margin_value' => ['required', 'numeric', 'min:0'],
        ]);

        $this->marginService->updateMargin(
            $validated['broker_margin_type'],
            (float) $validated['broker_margin_value'],
            $request->user()
        );

        return redirect()->route('admin.margins.edit')
            ->with('status', 'Super Admin profit margin configuration has been saved successfully.');
    }
}
