<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AircraftStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAircraftRequest;
use App\Http\Requests\UpdateAircraftRequest;
use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\Operator;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AircraftController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $this->authorize('viewAny', Aircraft::class);
        $aircraft = Aircraft::query()->with('operator', 'type')->when(request('operator_id'), fn ($query, $operator) => $query->where('operator_id', $operator))->latest()->paginate(20)->withQueryString();

        return view('admin.aircraft.index', compact('aircraft'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->authorize('create', Aircraft::class);

        return view('admin.aircraft.form', ['aircraft' => new Aircraft, 'operators' => Operator::query()->orderBy('company_name')->get(), 'types' => AircraftType::query()->where('is_active', true)->orderBy('name')->get()]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAircraftRequest $request): RedirectResponse
    {
        $aircraft = Aircraft::query()->create([...$request->validated(), 'status' => AircraftStatus::Active]);

        return redirect()->route('admin.aircraft.show', $aircraft)->with('status', 'Aircraft created.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Aircraft $aircraft): View
    {
        $this->authorize('view', $aircraft);

        return view('admin.aircraft.show', ['aircraft' => $aircraft->load('operator', 'type')]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Aircraft $aircraft): View
    {
        $this->authorize('update', $aircraft);

        return view('admin.aircraft.form', ['aircraft' => $aircraft, 'operators' => Operator::query()->orderBy('company_name')->get(), 'types' => AircraftType::query()->where('is_active', true)->orderBy('name')->get()]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAircraftRequest $request, Aircraft $aircraft): RedirectResponse
    {
        $aircraft->update($request->validated());

        return redirect()->route('admin.aircraft.show', $aircraft)->with('status', 'Aircraft updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Aircraft $aircraft): RedirectResponse
    {
        $this->authorize('delete', $aircraft);
        $aircraft->delete();

        return redirect()->route('admin.aircraft.index')->with('status', 'Aircraft archived.');
    }
}
