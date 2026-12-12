<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AircraftStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAircraftRequest;
use App\Http\Requests\UpdateAircraftPricingRequest;
use App\Http\Requests\UpdateAircraftRequest;
use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\Operator;
use App\Services\CsvImportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AircraftController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Aircraft::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'operator_id' => ['nullable', 'integer'],
            'aircraft_type_id' => ['nullable', 'integer'],
            'base_location' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::enum(AircraftStatus::class)],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $operatorId = $filters['operator_id'] ?? null;
        $aircraftTypeId = $filters['aircraft_type_id'] ?? null;
        $baseLocation = trim((string) ($filters['base_location'] ?? ''));
        $status = $filters['status'] ?? null;

        $aircraft = Aircraft::query()
            ->with('operator', 'type')
            ->when($operatorId, fn (Builder $query, int|string $id): Builder => $query->where('operator_id', (int) $id))
            ->when($aircraftTypeId, fn (Builder $query, int|string $id): Builder => $query->where('aircraft_type_id', (int) $id))
            ->when($status, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($baseLocation !== '', fn (Builder $query): Builder => $query->whereRaw('LOWER(TRIM(base_location)) = ?', [mb_strtolower($baseLocation)]))
            ->when($search !== '', fn (Builder $query): Builder => $query->where(fn (Builder $nested): Builder => $nested
                ->where('registration_number', 'like', "%{$search}%")
                ->orWhere('base_location', 'like', "%{$search}%")
                ->orWhereHas('type', fn (Builder $typeQuery): Builder => $typeQuery->where('name', 'like', "%{$search}%"))
                ->orWhereHas('operator', fn (Builder $opQuery): Builder => $opQuery
                    ->where('company_name', 'like', "%{$search}%")
                    ->orWhere('operator_number', 'like', "%{$search}%"))))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $operators = Operator::query()->orderBy('company_name')->get(['id', 'company_name']);
        $aircraftTypes = AircraftType::query()->orderBy('name')->get(['id', 'name']);
        $baseLocations = Aircraft::query()
            ->whereNotNull('base_location')
            ->where('base_location', '!=', '')
            ->distinct()
            ->orderBy('base_location')
            ->pluck('base_location')
            ->map(static fn (string $value): string => trim($value))
            ->filter(static fn (string $value): bool => $value !== '')
            ->unique(static fn (string $value): string => mb_strtolower($value))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return view('admin.aircraft.index', compact('aircraft', 'operators', 'aircraftTypes', 'baseLocations'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): View
    {
        $this->authorize('create', Aircraft::class);

        $selectedOperatorId = $request->integer('operator_id') ?: null;

        return view('admin.aircraft.form', [
            'aircraft' => new Aircraft(['operator_id' => $selectedOperatorId]),
            'operators' => Operator::query()->orderBy('company_name')->get(),
            'types' => AircraftType::query()->with('category')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAircraftRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if (! isset($data['minimum_hours']) || $data['minimum_hours'] === null) {
            $operatorDefault = Operator::query()->whereKey($data['operator_id'])->value('default_minimum_hours');
            $data['minimum_hours'] = $operatorDefault ?? 1;
        }

        $aircraft = Aircraft::query()->create([...$data, 'status' => AircraftStatus::Active]);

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

        return view('admin.aircraft.form', [
            'aircraft' => $aircraft,
            'operators' => Operator::query()->orderBy('company_name')->get(),
            'types' => AircraftType::query()->with('category')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAircraftRequest $request, Aircraft $aircraft): RedirectResponse
    {
        $data = $request->validated();
        $data['minimum_hours'] = $data['minimum_hours'] ?? $aircraft->minimum_hours ?? 1;
        $aircraft->update($data);

        return redirect()->route('admin.aircraft.show', $aircraft)->with('status', 'Aircraft updated.');
    }

    public function updatePricing(UpdateAircraftPricingRequest $request, Aircraft $aircraft): RedirectResponse
    {
        $data = $request->validated();
        $data['minimum_hours'] = $data['minimum_hours'] ?? $aircraft->minimum_hours ?? 1;
        $aircraft->update($data);

        return back()->with('status', 'Pricing updated for '.$aircraft->registration_number.'.');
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

    public function import(Request $request, CsvImportService $csv): RedirectResponse
    {
        $this->authorize('create', Aircraft::class);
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
        $validStatuses = array_map(static fn (AircraftStatus $s): string => $s->value, AircraftStatus::cases());

        DB::transaction(function () use ($rows, $validStatuses, &$created, &$updated, &$rowErrors): void {
            foreach ($rows as $row) {
                $line = $row['line'];
                $d = $row['data'];

                $operator = null;
                if (! empty($d['operator_id'])) {
                    $operator = Operator::query()->find((int) $d['operator_id']);
                }
                if (! $operator && ! empty($d['operator_number'])) {
                    $operator = Operator::query()->where('operator_number', $d['operator_number'])->first();
                }
                if (! $operator && ! empty($d['operator_email'])) {
                    $operator = Operator::query()->where('email', $d['operator_email'])->first();
                }
                $operatorLookup = $d['operator'] ?? $d['operator_company'] ?? $d['company_name'] ?? null;
                if (! $operator && $operatorLookup) {
                    $operator = Operator::query()
                        ->where('operator_number', $operatorLookup)
                        ->orWhere('email', $operatorLookup)
                        ->orWhere('company_name', $operatorLookup)
                        ->first();
                }

                $type = null;
                if (! empty($d['aircraft_type_id'])) {
                    $type = AircraftType::query()->find((int) $d['aircraft_type_id']);
                }
                $typeLookup = $d['aircraft_type'] ?? $d['type'] ?? $d['model'] ?? null;
                if (! $type && $typeLookup) {
                    $type = AircraftType::query()
                        ->where('name', $typeLookup)
                        ->orWhere('model', $typeLookup)
                        ->first();
                }

                if (! $operator) {
                    $rowErrors[] = 'Row '.$line.': Operator not found (provide operator_id, operator_number, operator_email, or company name).';

                    continue;
                }

                if (! $type) {
                    $rowErrors[] = 'Row '.$line.': Aircraft type not found (provide aircraft_type_id or aircraft_type name).';

                    continue;
                }

                $validator = Validator::make($d, [
                    'registration_number' => ['required', 'string', 'max:30'],
                    'passenger_capacity' => ['required', 'integer', 'min:1', 'max:30'],
                    'crew_capacity' => ['nullable', 'integer', 'min:1', 'max:10'],
                    'base_location' => ['nullable', 'string', 'max:150'],
                    'range_km' => ['nullable', 'integer', 'min:1'],
                    'cruise_speed_kmh' => ['nullable', 'integer', 'min:1'],
                    'baggage_capacity' => ['nullable', 'string', 'max:150'],
                    'year' => ['nullable', 'integer', 'min:1950', 'max:'.(now()->year + 1)],
                    'hourly_price' => ['nullable', 'numeric', 'min:0'],
                    'minimum_hours' => ['nullable', 'numeric', 'min:0'],
                    'maximum_passenger_weight_kg' => ['nullable', 'numeric', 'min:0'],
                    'maximum_baggage_kg' => ['nullable', 'numeric', 'min:0'],
                    'status' => ['nullable', Rule::in($validStatuses)],
                    'description' => ['nullable', 'string', 'max:5000'],
                ]);

                if ($validator->fails()) {
                    $rowErrors[] = 'Row '.$line.': '.implode(' ', $validator->errors()->all());

                    continue;
                }

                $reg = strtoupper($d['registration_number']);
                $existing = Aircraft::query()->where('registration_number', $reg)->first();

                $payload = [
                    'operator_id' => $operator->id,
                    'aircraft_type_id' => $type->id,
                    'registration_number' => $reg,
                    'passenger_capacity' => (int) $d['passenger_capacity'],
                    'crew_capacity' => ! empty($d['crew_capacity']) ? (int) $d['crew_capacity'] : 1,
                    'base_location' => ($d['base_location'] ?? '') !== '' ? $d['base_location'] : null,
                    'range_km' => ($d['range_km'] ?? '') !== '' ? (int) $d['range_km'] : null,
                    'cruise_speed_kmh' => ($d['cruise_speed_kmh'] ?? '') !== '' ? (int) $d['cruise_speed_kmh'] : null,
                    'baggage_capacity' => ($d['baggage_capacity'] ?? '') !== '' ? $d['baggage_capacity'] : null,
                    'year' => ($d['year'] ?? '') !== '' ? (int) $d['year'] : null,
                    'description' => ($d['description'] ?? '') !== '' ? $d['description'] : null,
                    'status' => ! empty($d['status']) ? AircraftStatus::from($d['status']) : AircraftStatus::Active,
                ];

                $pricingPayload = [];
                foreach (['hourly_price', 'minimum_hours', 'maximum_passenger_weight_kg', 'maximum_baggage_kg'] as $numericCol) {
                    if (($d[$numericCol] ?? '') !== '') {
                        $pricingPayload[$numericCol] = (float) $d[$numericCol];
                    }
                }

                if ($existing) {
                    $existing->forceFill([...$payload, ...$pricingPayload])->save();
                    $updated++;
                } else {
                    $aircraft = new Aircraft($payload);
                    if ($pricingPayload !== []) {
                        $aircraft->forceFill($pricingPayload);
                    }
                    $aircraft->save();
                    $created++;
                }
            }
        });

        $summary = "CSV import complete: {$created} added, {$updated} updated.";
        if ($rowErrors !== []) {
            return redirect()->route('admin.aircraft.index')
                ->with('status', $summary)
                ->with('import_errors', $rowErrors);
        }

        return redirect()->route('admin.aircraft.index')->with('status', $summary);
    }

    public function importSample(CsvImportService $csv): StreamedResponse
    {
        $this->authorize('viewAny', Aircraft::class);
        $firstOperator = Operator::query()->value('company_name') ?? 'Himalayan Heli Services';
        $firstType = AircraftType::query()->value('name') ?? 'Bell 407';

        return $csv->downloadSample(
            'aircraft-sample.csv',
            ['registration_number', 'operator', 'aircraft_type', 'passenger_capacity', 'crew_capacity', 'base_location', 'range_km', 'cruise_speed_kmh', 'hourly_price', 'minimum_hours', 'maximum_passenger_weight_kg', 'maximum_baggage_kg', 'year', 'status', 'description'],
            [
                ['VT-JSR1', $firstOperator, $firstType, 6, 2, 'New Delhi', 600, 240, 125000, 2, 480, 80, 2022, 'active', 'VIP twin-aisle cabin'],
            ]
        );
    }
}
