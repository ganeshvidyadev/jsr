<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AircraftStatus;
use App\Enums\OperatorStatus;
use App\Enums\OperatorUserRole;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOperatorRequest;
use App\Http\Requests\UpdateAircraftPricingRequest;
use App\Http\Requests\UpdateOperatorCommercialTermsRequest;
use App\Http\Requests\UpdateOperatorRequest;
use App\Http\Requests\VerifyOperatorRequest;
use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\Operator;
use App\Models\User;
use App\Services\CsvImportService;
use App\Services\ReferenceNumberService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperatorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Operator::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $status = $filters['status'] ?? null;
        $city = trim((string) ($filters['city'] ?? ''));

        $operators = Operator::query()
            ->withCount('aircraft')
            ->when($status, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($city !== '', fn (Builder $query): Builder => $query->whereRaw('LOWER(TRIM(city)) = ?', [mb_strtolower($city)]))
            ->when($search !== '', fn (Builder $query): Builder => $query->where(fn (Builder $nested): Builder => $nested
                ->where('company_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $cities = Operator::query()
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city')
            ->map(static fn (string $value): string => trim($value))
            ->filter(static fn (string $value): bool => $value !== '')
            ->unique(static fn (string $value): string => mb_strtolower($value))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return view('admin.operators.index', compact('operators', 'cities'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->authorize('create', Operator::class);

        return view('admin.operators.form', ['operator' => new Operator]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreOperatorRequest $request, ReferenceNumberService $references): RedirectResponse
    {
        $operator = Operator::query()->create([...$request->validated(), 'operator_number' => $references->next('OP'), 'status' => OperatorStatus::PendingVerification]);
        $operator->statusHistories()->create(['to_status' => OperatorStatus::PendingVerification->value, 'changed_by_user_id' => $request->user()->id]);

        return redirect()->route('admin.operators.show', $operator)->with('status', 'Operator created pending verification.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Operator $operator): View
    {
        $this->authorize('view', $operator);

        return view('admin.operators.show', [
            'operator' => $operator->load('aircraft.type', 'statusHistories.changedBy', 'users', 'primaryUser'),
            'aircraftTypes' => AircraftType::query()->with('category')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Operator $operator): View
    {
        $this->authorize('update', $operator);

        return view('admin.operators.form', compact('operator'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateOperatorRequest $request, Operator $operator): RedirectResponse
    {
        $operator->update($request->validated());

        return redirect()->route('admin.operators.show', $operator)->with('status', 'Operator updated.');
    }

    public function updateCommercialTerms(UpdateOperatorCommercialTermsRequest $request, Operator $operator): RedirectResponse
    {
        $operator->update($request->validated());

        return redirect()->route('admin.operators.show', $operator)->with('status', 'Cancellation policy & commercial terms updated.');
    }

    public function storeQuickAircraft(Request $request, Operator $operator): RedirectResponse
    {
        $this->authorize('create', Aircraft::class);
        UpdateOperatorCommercialTermsRequest::prepareCommercialInput($request);

        $data = $request->validate([
            'aircraft_type_id' => ['required', 'integer', 'exists:aircraft_types,id'],
            'registration_number' => ['nullable', 'string', 'max:30', 'unique:aircraft,registration_number'],
            'passenger_capacity' => ['required', 'integer', 'min:1', 'max:30'],
            'base_location' => ['nullable', 'string', 'max:150'],
            ...UpdateAircraftPricingRequest::pricingRules(),
        ]);

        $registration = trim((string) ($data['registration_number'] ?? ''));
        if ($registration === '') {
            $registration = sprintf('IND-%d-%s', $operator->id, strtoupper(Str::random(4)));
        }

        $aircraft = Aircraft::query()->create([
            'operator_id' => $operator->id,
            'aircraft_type_id' => $data['aircraft_type_id'],
            'registration_number' => strtoupper($registration),
            'passenger_capacity' => $data['passenger_capacity'],
            'crew_capacity' => 2,
            'base_location' => ($data['base_location'] ?? null) ?: ($operator->base_location ?: $operator->city),
            'hourly_price' => $data['hourly_price'] ?? null,
            'fuel_surcharge_per_hour' => $data['fuel_surcharge_per_hour'] ?? null,
            'minimum_hours' => $data['minimum_hours'] ?? $operator->default_minimum_hours ?? 1,
            'crew_halt_charge' => $data['crew_halt_charge'] ?? $operator->default_crew_halt_charge,
            'night_halt_charge' => $data['night_halt_charge'] ?? $operator->default_night_halt_charge,
            'pricing_notes' => $data['pricing_notes'] ?? null,
            'maximum_passenger_weight_kg' => $data['maximum_passenger_weight_kg'] ?? null,
            'min_baggage_allowance_kg' => $data['min_baggage_allowance_kg'] ?? $operator->default_baggage_allowance_kg,
            'maximum_baggage_kg' => $data['maximum_baggage_kg'] ?? null,
            'booking_terms' => $data['booking_terms'] ?? null,
            'cancellation_policy' => $data['cancellation_policy'] ?? null,
            'cancellation_slabs' => $data['cancellation_slabs'] ?? null,
            'status' => AircraftStatus::Active,
        ]);

        return redirect()->route('admin.operators.show', $operator)->with('status', 'Added '.$aircraft->registration_number.' with pricing to '.$operator->company_name.'.');
    }

    public function verify(VerifyOperatorRequest $request, Operator $operator): RedirectResponse
    {
        DB::transaction(function () use ($request, $operator): void {
            $from = $operator->status;
            $operator->update(['status' => OperatorStatus::Verified, 'verified_by_user_id' => $request->user()->id, 'verified_at' => now()]);
            $operator->statusHistories()->create(['from_status' => $from->value, 'to_status' => OperatorStatus::Verified->value, 'changed_by_user_id' => $request->user()->id, 'notes' => $request->validated('notes')]);
        });

        return back()->with('status', 'Operator verified by authorized user.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Operator $operator): RedirectResponse
    {
        $this->authorize('delete', $operator);
        $operator->delete();

        return redirect()->route('admin.operators.index')->with('status', 'Operator archived.');
    }

    public function import(Request $request, CsvImportService $csv, ReferenceNumberService $references): RedirectResponse
    {
        $this->authorize('create', Operator::class);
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
        $validStatuses = array_map(static fn (OperatorStatus $s): string => $s->value, OperatorStatus::cases());

        DB::transaction(function () use ($rows, $references, $request, $validStatuses, &$created, &$updated, &$rowErrors): void {
            foreach ($rows as $row) {
                $line = $row['line'];
                $d = $row['data'];

                $validator = Validator::make($d, [
                    'operator_number' => ['nullable', 'string', 'max:50'],
                    'company_name' => ['required', 'string', 'max:180'],
                    'legal_name' => ['nullable', 'string', 'max:180'],
                    'contact_person' => ['required', 'string', 'max:150'],
                    'phone' => ['required', 'string', 'max:30'],
                    'whatsapp' => ['nullable', 'string', 'max:30'],
                    'email' => ['required', 'email', 'max:255'],
                    'website' => ['nullable', 'url', 'max:255'],
                    'address' => ['nullable', 'string', 'max:2000'],
                    'city' => ['nullable', 'string', 'max:100'],
                    'state' => ['nullable', 'string', 'max:100'],
                    'country' => ['nullable', 'string', 'max:100'],
                    'gst_number' => ['nullable', 'string', 'max:30'],
                    'base_location' => ['nullable', 'string', 'max:150'],
                    'emergency_contact' => ['nullable', 'string', 'max:100'],
                    'status' => ['nullable', Rule::in($validStatuses)],
                    'notes' => ['nullable', 'string', 'max:5000'],
                ]);

                if ($validator->fails()) {
                    $rowErrors[] = 'Row '.$line.': '.implode(' ', $validator->errors()->all());

                    continue;
                }

                $regions = array_values(array_filter(array_map('trim', preg_split('/[|;,]/', (string) ($d['operating_regions'] ?? '')) ?: [])));
                $existing = null;

                if (! empty($d['operator_number'])) {
                    $existing = Operator::query()->where('operator_number', $d['operator_number'])->first();
                }
                if (! $existing) {
                    $existing = Operator::query()->where('email', $d['email'])->first();
                }

                $payload = [
                    'company_name' => $d['company_name'],
                    'legal_name' => ($d['legal_name'] ?? '') !== '' ? $d['legal_name'] : null,
                    'contact_person' => $d['contact_person'],
                    'phone' => $d['phone'],
                    'whatsapp' => ($d['whatsapp'] ?? '') !== '' ? $d['whatsapp'] : null,
                    'email' => strtolower($d['email']),
                    'website' => ($d['website'] ?? '') !== '' ? $d['website'] : null,
                    'address' => ($d['address'] ?? '') !== '' ? $d['address'] : null,
                    'city' => ($d['city'] ?? '') !== '' ? $d['city'] : null,
                    'state' => ($d['state'] ?? '') !== '' ? $d['state'] : null,
                    'country' => ($d['country'] ?? '') !== '' ? $d['country'] : 'India',
                    'gst_number' => ($d['gst_number'] ?? '') !== '' ? $d['gst_number'] : null,
                    'base_location' => ($d['base_location'] ?? '') !== '' ? $d['base_location'] : null,
                    'operating_regions' => $regions ?: null,
                    'emergency_contact' => ($d['emergency_contact'] ?? '') !== '' ? $d['emergency_contact'] : null,
                    'notes' => ($d['notes'] ?? '') !== '' ? $d['notes'] : null,
                ];

                if ($existing) {
                    if (! empty($d['status'])) {
                        $payload['status'] = $d['status'];
                    }
                    $existing->update($payload);
                    $updated++;
                } else {
                    $status = ! empty($d['status']) ? OperatorStatus::from($d['status']) : OperatorStatus::PendingVerification;
                    $operator = Operator::query()->create([
                        ...$payload,
                        'operator_number' => ! empty($d['operator_number']) ? $d['operator_number'] : $references->next('OP'),
                        'status' => $status,
                        'verified_by_user_id' => $status === OperatorStatus::Verified ? $request->user()->id : null,
                        'verified_at' => $status === OperatorStatus::Verified ? now() : null,
                    ]);
                    $operator->statusHistories()->create([
                        'to_status' => $status->value,
                        'changed_by_user_id' => $request->user()->id,
                        'notes' => 'Imported via CSV',
                    ]);
                    $created++;
                }
            }
        });

        $summary = "CSV import complete: {$created} added, {$updated} updated.";
        if ($rowErrors !== []) {
            return redirect()->route('admin.operators.index')
                ->with('status', $summary)
                ->with('import_errors', $rowErrors);
        }

        return redirect()->route('admin.operators.index')->with('status', $summary);
    }

    public function importSample(CsvImportService $csv): StreamedResponse
    {
        $this->authorize('viewAny', Operator::class);

        return $csv->downloadSample(
            'operators-sample.csv',
            ['operator_number', 'company_name', 'legal_name', 'contact_person', 'phone', 'whatsapp', 'email', 'city', 'state', 'country', 'gst_number', 'base_location', 'operating_regions', 'status', 'notes'],
            [
                ['', 'Himalayan Heli Services', 'Himalayan Heli Pvt Ltd', 'Rajesh Rawat', '+91 98111 00001', '+91 98111 00001', 'ops@himalayanheli.in', 'Dehradun', 'Uttarakhand', 'India', '05AABCH1234F1Z5', 'Dehradun Sahastradhara', 'Uttarakhand|Himachal Pradesh|Delhi', 'verified', 'Char Dham & mountain fleet'],
            ]
        );
    }

    public function storeUser(Request $request, Operator $operator): RedirectResponse
    {
        abort_unless($request->user()?->can('users.manage') || $request->user()?->can('operators.manage'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'operator_role' => ['required', Rule::enum(OperatorUserRole::class)],
        ]);

        DB::transaction(function () use ($data, $operator): void {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => Hash::make($data['password']),
                'operator_id' => $operator->id,
                'operator_role' => $data['operator_role'],
            ]);
            $user->assignRole(UserRole::Operator->value);

            if (! $operator->user_id) {
                $operator->forceFill(['user_id' => $user->id])->save();
            }
        });

        return back()->with('status', 'Operator user added with role '.OperatorUserRole::from($data['operator_role'])->label().'.');
    }

    public function updateUserRole(Request $request, Operator $operator, User $user): RedirectResponse
    {
        abort_unless($request->user()?->can('users.manage') || $request->user()?->can('operators.manage'), 403);
        abort_unless((int) $user->operator_id === $operator->id || (int) $operator->user_id === $user->id, 404);

        $data = $request->validate([
            'operator_role' => ['required', Rule::enum(OperatorUserRole::class)],
        ]);

        $user->update([
            'operator_id' => $operator->id,
            'operator_role' => $data['operator_role'],
        ]);

        return back()->with('status', 'Updated '.$user->name.' role to '.OperatorUserRole::from($data['operator_role'])->label().'.');
    }

    public function destroyUser(Request $request, Operator $operator, User $user): RedirectResponse
    {
        abort_unless($request->user()?->can('users.manage') || $request->user()?->can('operators.manage'), 403);
        abort_unless((int) $user->operator_id === $operator->id || (int) $operator->user_id === $user->id, 404);

        DB::transaction(function () use ($operator, $user): void {
            $user->update(['operator_id' => null, 'operator_role' => null]);
            if ((int) $operator->user_id === $user->id) {
                $replacement = $operator->users()->whereKeyNot($user->id)->first();
                $operator->forceFill(['user_id' => $replacement?->id])->save();
            }
        });

        return back()->with('status', 'Removed '.$user->name.' from '.$operator->company_name.'.');
    }
}
