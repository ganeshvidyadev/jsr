<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LocationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Models\Location;
use App\Services\LocationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Location::class);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:255'], 'active' => ['nullable', 'boolean']]);
        $locations = Location::query()
            ->when($filters['search'] ?? null, fn (Builder $query, string $search): Builder => $query->where(
                fn (Builder $nested): Builder => $nested->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")->orWhere('city', 'like', "%{$search}%")
            ))
            ->when(isset($filters['active']), fn (Builder $query): Builder => $query->where('is_active', $filters['active']))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.locations.index', compact('locations'));
    }

    public function create(): View
    {
        $this->authorize('create', Location::class);

        return view('admin.locations.form', ['location' => new Location([
            'country' => 'India', 'location_type' => LocationType::Helipad, 'is_active' => true, 'landing_permission_required' => false,
        ])]);
    }

    public function store(StoreLocationRequest $request, LocationService $service): RedirectResponse
    {
        $location = $service->create($request->validated());

        return redirect()->route('admin.locations.show', $location)->with('status', 'Location created.');
    }

    public function show(Location $location): View
    {
        $this->authorize('view', $location);

        return view('admin.locations.show', compact('location'));
    }

    public function edit(Location $location): View
    {
        $this->authorize('update', $location);

        return view('admin.locations.form', compact('location'));
    }

    public function update(UpdateLocationRequest $request, Location $location, LocationService $service): RedirectResponse
    {
        $service->update($location, $request->validated());

        return redirect()->route('admin.locations.show', $location)->with('status', 'Location updated.');
    }

    public function destroy(Location $location, LocationService $service): RedirectResponse
    {
        $this->authorize('delete', $location);
        $service->archive($location);

        return redirect()->route('admin.locations.index')->with('status', 'Location archived.');
    }
}
