<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LocationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Models\Location;
use App\Services\CsvImportService;
use App\Services\LocationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function import(Request $request, CsvImportService $csv): RedirectResponse
    {
        $this->authorize('create', Location::class);
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $rows = $csv->parse($request->file('csv_file'));
        if ($rows === []) {
            return back()->withErrors(['csv_file' => 'The uploaded CSV file contains no data rows.']);
        }

        $created = 0;
        $updated = 0;
        $rowErrors = [];
        $validTypes = array_map(static fn (LocationType $t): string => $t->value, LocationType::cases());

        DB::transaction(function () use ($rows, $csv, $validTypes, &$created, &$updated, &$rowErrors): void {
            foreach ($rows as $row) {
                $line = $row['line'];
                $d = $row['data'];

                $locationType = strtolower(str_replace([' ', '_'], '-', (string) ($d['location_type'] ?? 'helipad')));
                if ($locationType === '') {
                    $locationType = LocationType::Helipad->value;
                }

                $d['location_type'] = $locationType;

                $validator = Validator::make($d, [
                    'name' => ['required', 'string', 'max:255'],
                    'code' => ['nullable', 'string', 'max:20'],
                    'city' => ['required', 'string', 'max:100'],
                    'state' => ['nullable', 'string', 'max:100'],
                    'country' => ['nullable', 'string', 'max:100'],
                    'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
                    'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
                    'location_type' => ['required', Rule::in($validTypes)],
                    'operating_hours' => ['nullable', 'string', 'max:255'],
                    'formatted_address' => ['nullable', 'string', 'max:2000'],
                    'notes' => ['nullable', 'string', 'max:5000'],
                ]);

                if ($validator->fails()) {
                    $rowErrors[] = 'Row '.$line.': '.implode(' ', $validator->errors()->all());

                    continue;
                }

                $existing = null;
                if (! empty($d['code'])) {
                    $existing = Location::query()->where('code', $d['code'])->first();
                }
                if (! $existing) {
                    $existing = Location::query()
                        ->where('name', $d['name'])
                        ->where('city', $d['city'])
                        ->first();
                }

                $payload = [
                    'name' => $d['name'],
                    'code' => ($d['code'] ?? '') !== '' ? strtoupper($d['code']) : null,
                    'city' => $d['city'],
                    'state' => ($d['state'] ?? '') !== '' ? $d['state'] : null,
                    'country' => ($d['country'] ?? '') !== '' ? $d['country'] : 'India',
                    'latitude' => ($d['latitude'] ?? '') !== '' ? (float) $d['latitude'] : null,
                    'longitude' => ($d['longitude'] ?? '') !== '' ? (float) $d['longitude'] : null,
                    'location_type' => $locationType,
                    'landing_permission_required' => $csv->parseBoolean($d['landing_permission_required'] ?? null, $locationType !== LocationType::Airport->value),
                    'is_active' => $csv->parseBoolean($d['is_active'] ?? null, true),
                    'operating_hours' => ($d['operating_hours'] ?? '') !== '' ? $d['operating_hours'] : null,
                    'notes' => ($d['notes'] ?? '') !== '' ? $d['notes'] : null,
                ];

                $extra = [];
                if (array_key_exists('landing_approved', $d) && $d['landing_approved'] !== '') {
                    $extra['landing_approved'] = $csv->parseBoolean($d['landing_approved'], false);
                }
                if (($d['formatted_address'] ?? '') !== '') {
                    $extra['formatted_address'] = $d['formatted_address'];
                }

                if ($existing) {
                    $existing->forceFill([...$payload, ...$extra])->save();
                    $updated++;
                } else {
                    $location = new Location($payload);
                    if ($extra !== []) {
                        $location->forceFill($extra);
                    }
                    $location->save();
                    $created++;
                }
            }
        });

        $summary = "CSV import complete: {$created} added, {$updated} updated.";
        if ($rowErrors !== []) {
            return redirect()->route('admin.locations.index')
                ->with('status', $summary)
                ->with('import_errors', $rowErrors);
        }

        return redirect()->route('admin.locations.index')->with('status', $summary);
    }

    public function importSample(CsvImportService $csv): StreamedResponse
    {
        $this->authorize('viewAny', Location::class);

        return $csv->downloadSample(
            'locations-sample.csv',
            ['name', 'code', 'city', 'state', 'country', 'latitude', 'longitude', 'location_type', 'landing_permission_required', 'landing_approved', 'is_active', 'operating_hours', 'notes'],
            [
                ['Safdarjung Helipad', 'VIDD', 'New Delhi', 'Delhi', 'India', '28.5845', '77.2058', 'helipad', '1', '1', '1', '06:00-18:00', 'Central Delhi VIP helipad'],
                ['Indira Gandhi International Airport', 'VIDP', 'New Delhi', 'Delhi', 'India', '28.5562', '77.1000', 'airport', '0', '1', '1', '24x7', 'Main international airport'],
            ]
        );
    }
}
