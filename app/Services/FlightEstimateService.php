<?php

namespace App\Services;

use App\Enums\BookingType;
use App\Enums\StopSource;
use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\AviationService;
use App\Models\JsrBooking;
use App\Models\Location;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FlightEstimateService
{
    public const DISCLAIMER = 'This is an expected quotation based on the currently available information. The final price, helicopter availability, permissions, landing feasibility, taxes and operational charges are subject to confirmation by the helicopter operator. The final quotation may change before booking.';

    public const PERMISSION_EXCLUDED_NOTE = 'Note: Location permission expenses excluded from price.';

    public const CHARGES = ['flying' => 'Base flying charge', 'positioning' => 'Positioning / ferry charge', 'landing' => 'Landing charges', 'airport_handling' => 'Airport handling', 'ground_handling' => 'Ground handling', 'crew' => 'Crew expenses', 'waiting' => 'Waiting / overnight expenses', 'permission' => 'Permission expenses', 'brokerage' => 'Brokerage / service fee', 'other' => 'Other operator charges', 'tax' => 'Taxes'];

    public function setting(string $key, ?string $default = null): ?string
    {
        return DB::table('flight_settings')->where('key', $key)->value('value') ?? $default;
    }

    /** @return array{name:string,source:string,place_id:?string,formatted_address:string,latitude:float,longitude:float,location_type:string,location_id:int,city:?string,state:?string,country:?string} */
    public function location(int $id): array
    {
        $location = Location::query()->where('is_active', true)->findOrFail($id);
        if ($location->latitude === null || $location->longitude === null) {
            throw ValidationException::withMessages(['stops' => 'This location needs coordinates before an air estimate is available.']);
        }
        $type = $location->location_type->value;
        $approved = $type === 'airport' || ($type === 'helipad' && $location->landing_approved);

        return [
            'name' => $location->name,
            'source' => $type === 'airport' ? StopSource::Airport->value : StopSource::Helipad->value,
            'place_id' => $location->place_id,
            'formatted_address' => $location->formatted_address ?: $location->name.', '.$location->city,
            'latitude' => (float) $location->latitude,
            'longitude' => (float) $location->longitude,
            'location_type' => $approved ? ($type === 'airport' ? 'airport' : 'approved-helipad') : 'non-airport',
            'location_id' => $location->id,
            'city' => $location->city,
            'state' => $location->state,
            'country' => $location->country,
        ];
    }

    /**
     * Resolve one submitted stop: a listed airport/helipad by id, or a Google Places result.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function resolveStop(array $input): array
    {
        if (! empty($input['location_id'])) {
            return $this->location((int) $input['location_id']);
        }
        if (! isset($input['latitude'], $input['longitude']) || empty($input['name'])) {
            throw ValidationException::withMessages(['stops' => 'Choose each location from the list or from Google search.']);
        }

        return [
            'name' => (string) $input['name'],
            'source' => StopSource::Google->value,
            'place_id' => $input['place_id'] ?? null,
            'formatted_address' => (string) ($input['formatted_address'] ?? $input['name']),
            'latitude' => (float) $input['latitude'],
            'longitude' => (float) $input['longitude'],
            'location_type' => 'non-airport',
            'location_id' => null,
            'city' => $input['city'] ?? null,
            'state' => $input['state'] ?? null,
            'country' => $input['country'] ?? 'India',
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $inputs
     * @return list<array<string, mixed>>
     */
    public function resolveStops(array $inputs): array
    {
        return array_map(fn (array $input): array => $this->resolveStop($input), array_values($inputs));
    }

    /** @param array{latitude:float,longitude:float} $from
     * @param array{latitude:float,longitude:float} $to */
    public function distance(array $from, array $to): float
    {
        $latitude = deg2rad($to['latitude'] - $from['latitude']);
        $longitude = deg2rad($to['longitude'] - $from['longitude']);
        $value = sin($latitude / 2) ** 2 + cos(deg2rad($from['latitude'])) * cos(deg2rad($to['latitude'])) * sin($longitude / 2) ** 2;

        return 6371.0088 * 2 * asin(sqrt(min(1, max(0, $value))));
    }

    /**
     * Air distance of every flown leg, in order. Round trips fly back to the first stop.
     *
     * @param  list<array<string, mixed>>  $stops
     * @return list<float>
     */
    public function legs(array $stops, string $tripType): array
    {
        $legs = [];
        for ($index = 1; $index < count($stops); $index++) {
            $legs[] = $this->distance($stops[$index - 1], $stops[$index]);
        }
        if ($tripType === 'round-trip' && count($stops) > 1) {
            $legs[] = $this->distance($stops[count($stops) - 1], $stops[0]);
        }

        return $legs;
    }

    public function catalog(): Builder
    {
        return Aircraft::query()->where('status', 'active')->whereNotNull('hourly_price')->where('hourly_price', '>', 0)->where('cruise_speed_kmh', '>', 0)->whereNotNull('maximum_passenger_weight_kg')->whereNotNull('maximum_baggage_kg')->whereHas('type', fn (Builder $query): Builder => $query->where('is_active', true))->whereHas('operator', fn (Builder $query): Builder => $query->where('status', 'verified'))->whereHas('base', fn (Builder $query): Builder => $query->where('is_active', true)->whereNotNull('latitude')->whereNotNull('longitude'));
    }

    public function assertEligible(Aircraft $aircraft, JsrBooking $booking): void
    {
        $stops = $booking->stopList();
        $active = $this->catalog()->whereKey($aircraft->id)->whereHas('services', fn (Builder $query): Builder => $query->where('aviation_services.id', $booking->aviation_service_id)->where('is_active', true))->exists();
        $blocked = DB::table('aircraft_availabilities')->where('aircraft_id', $aircraft->id)->whereBetween('date', [$booking->departure_at->toDateString(), ($booking->return_at ?? $booking->departure_at)->toDateString()])->where('status', '!=', 'available')->exists();
        $regions = array_map('mb_strtolower', $aircraft->operator->operating_regions ?? []);
        $covered = function (array $location) use ($regions): bool {
            return $regions === [] || count(array_intersect($regions, array_map('mb_strtolower', array_filter([$location['city'] ?? null, $location['state'] ?? null, $location['country'] ?? null])))) > 0;
        };
        $uncovered = array_filter($stops, fn (array $stop): bool => ! $covered($stop));
        if (! $active || $blocked || $uncovered !== []) {
            throw ValidationException::withMessages(['aircraft_type_id' => 'This helicopter is not eligible for the selected service, route or dates.']);
        }
        $seats = min($aircraft->passenger_capacity, $aircraft->type?->seat_capacity ?? PHP_INT_MAX);
        if ($booking->passengers > $seats || $booking->passenger_weight_kg > $aircraft->maximum_passenger_weight_kg || $booking->baggage_kg > $aircraft->maximum_baggage_kg) {
            throw ValidationException::withMessages(['passengers' => 'Passenger count, total passenger weight or baggage exceeds this helicopter’s limits.']);
        }
        $range = $this->rangeKm($aircraft);
        if ($range !== null && max($this->legs($stops, $booking->trip_type) ?: [0]) > $range) {
            throw ValidationException::withMessages(['stops' => 'A leg of this route exceeds the helicopter range. Add a refuelling stop or contact operations.']);
        }
    }

    /**
     * Flying range of an aircraft, limited by its type's maximum range.
     */
    public function rangeKm(Aircraft $aircraft): ?int
    {
        $ranges = array_filter([$aircraft->range_km, $aircraft->type?->max_range_km]);

        return $ranges === [] ? null : (int) min($ranges);
    }

    /** @return array{attributes:array<string,mixed>,charges:array<string,string>} */
    public function calculate(JsrBooking $booking, Aircraft $aircraft): array
    {
        $this->assertEligible($aircraft, $booking);
        $stops = $booking->stopList();
        $legs = $this->legs($stops, $booking->trip_type);
        $distance = array_sum($legs);
        $hours = $distance / $aircraft->cruise_speed_kmh;
        $billable = max($hours, (float) $aircraft->minimum_hours);
        $base = $this->location($aircraft->base_location_id);
        $lastLocation = $booking->trip_type === 'round-trip' ? $stops[0] : $stops[count($stops) - 1];
        $ferryDistanceKm = $this->distance($base, $stops[0]) + $this->distance($lastLocation, $base);
        $ferryHours = $ferryDistanceKm / $aircraft->cruise_speed_kmh;

        $nonLandingSites = collect($stops)->where('location_type', 'non-airport');
        $chargeableSites = $nonLandingSites->whereNotNull('location_id')->unique('location_id')->count();
        $excludedSites = $nonLandingSites->whereNull('location_id')->count();

        $charges = [];
        foreach (self::CHARGES as $code => $label) {
            $charges[$code] = $this->setting('charge_'.$code, '0.00');
        }
        $effectiveHourlyPrice = $aircraft->effectiveHourlyPrice();
        $charges['flying'] = FlightMoney::multiply($effectiveHourlyPrice, $billable);
        $charges['positioning'] = FlightMoney::multiply($effectiveHourlyPrice, $ferryHours);
        $permissionPrice = $this->setting('permission_per_site');
        $charges['permission'] = FlightMoney::multiply($permissionPrice ?? '0.00', $chargeableSites);

        $marginVal = (float) $this->setting('broker_margin_value', '0');
        $marginType = $this->setting('broker_margin_type', 'percent');
        if ($marginVal > 0 && FlightMoney::minor($charges['brokerage']) === 0) {
            $baseCostMinor = FlightMoney::minor($charges['flying']) + FlightMoney::minor($charges['positioning']);
            $charges['brokerage'] = $marginType === 'fixed'
                ? FlightMoney::decimal((int) round($marginVal * 100))
                : FlightMoney::decimal((int) round($baseCostMinor * ($marginVal / 100.0)));
        }

        $subtotal = array_sum(array_map(fn (string $code): int => $code === 'tax' ? 0 : FlightMoney::minor($charges[$code]), array_keys($charges)));
        $charges['tax'] = FlightMoney::decimal(intdiv($subtotal * (int) $this->setting('tax_basis_points', '0') + 5000, 10000));

        return ['attributes' => [
            'aircraft_id' => $aircraft->id,
            'air_distance_km' => round($distance, 3),
            'flight_hours' => round($hours, 4),
            'billable_hours' => round($billable, 4),
            'ferry_hours' => round($ferryHours, 4),
            'hourly_price' => $effectiveHourlyPrice,
            'total' => FlightMoney::decimal(array_sum(array_map(FlightMoney::minor(...), $charges))),
            'currency' => $booking->currency,
            'permission_required' => $nonLandingSites->isNotEmpty(),
            'permission_cost_unknown' => $excludedSites > 0 || ($chargeableSites > 0 && $permissionPrice === null),
            'snapshot' => [
                'service' => $booking->service?->name,
                'helicopter' => $aircraft->type->name,
                'registration' => $aircraft->registration_number,
                'base' => $base,
                'local_base' => $this->baseMatchesRoute($aircraft, $stops),
                'ferry_km' => round($ferryDistanceKm, 1),
                'legs_km' => array_map(fn (float $leg): float => round($leg, 1), $legs),
                'permission_excluded_sites' => $excludedSites,
                'minimum_hours' => $aircraft->minimum_hours,
                'min_baggage_allowance_kg' => $aircraft->resolvedMinBaggageAllowanceKg(),
                'cruise_speed_kmh' => $aircraft->cruise_speed_kmh,
                'passenger_capacity' => $aircraft->passenger_capacity,
                'maximum_passenger_weight_kg' => $aircraft->maximum_passenger_weight_kg,
                'maximum_baggage_kg' => $aircraft->maximum_baggage_kg,
                'booking_terms' => $aircraft->resolvedBookingTerms(),
                'cancellation_slabs' => $aircraft->resolvedCancellationSlabs(),
                'cancellation_policy' => $aircraft->resolvedCancellationPolicy(),
            ],
        ], 'charges' => $charges];
    }

    /**
     * Whether the aircraft's base airport/helipad matches any stop location or city on the route.
     *
     * @param  list<array<string, mixed>>  $stops
     */
    public function baseMatchesRoute(Aircraft $aircraft, array $stops): bool
    {
        $baseId = $aircraft->base_location_id;
        $baseCity = mb_strtolower(trim((string) ($aircraft->base?->city ?? '')));

        foreach ($stops as $stop) {
            if ($baseId && isset($stop['location_id']) && (int) $stop['location_id'] === $baseId) {
                return true;
            }
            $stopCity = mb_strtolower(trim((string) ($stop['city'] ?? '')));
            if ($baseCity !== '' && $stopCity !== '' && $baseCity === $stopCity) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cheapest eligible aircraft of a helicopter type for this booking, preferring local-base aircraft first.
     *
     * @return array{aircraft:Aircraft,price:array{attributes:array<string,mixed>,charges:array<string,string>}}|null
     */
    public function cheapestOfType(JsrBooking $booking, int $aircraftTypeId, ?int $operatorId = null): ?array
    {
        $best = null;
        $bestIsLocal = false;
        $stops = $booking->stopList();
        $candidates = $this->catalog()->with('type', 'operator', 'base')->where('aircraft_type_id', $aircraftTypeId)
            ->when($operatorId, fn (Builder $query, int $id): Builder => $query->where('operator_id', $id))->get();
        foreach ($candidates as $aircraft) {
            try {
                $price = $this->calculate($booking, $aircraft);
            } catch (ValidationException) {
                continue;
            }
            $isLocal = $this->baseMatchesRoute($aircraft, $stops);
            if (
                $best === null
                || ($isLocal && ! $bestIsLocal)
                || ($isLocal === $bestIsLocal && FlightMoney::minor($price['attributes']['total']) < FlightMoney::minor($best['price']['attributes']['total']))
            ) {
                $best = ['aircraft' => $aircraft, 'price' => $price];
                $bestIsLocal = $isLocal;
            }
        }

        return $best;
    }

    /**
     * Helicopter types that can fly this journey, local-base and smallest suitable cabin first.
     * The suggested type has the fewest seats that still carry every passenger.
     *
     * @param  array<string, mixed>  $journey  aviation_service_id, stops, trip_type, departure_at, return_at, passengers, passenger_weight_kg, baggage_kg
     * @return list<array{id:int,name:string,seat_capacity:int,max_range_km:?int,hourly_price:string,estimate:string,currency:string,aircraft_count:int,local_base:bool,base_city:?string,base_name:?string,ferry_km:float,ferry_hours:float,suggested:bool}>
     */
    public function availableTypes(array $journey): array
    {
        $booking = $this->draft($journey);
        $stops = $booking->stopList();
        $types = [];
        foreach ($this->catalog()->with('type', 'operator', 'base')->get() as $aircraft) {
            try {
                $price = $this->calculate($booking, $aircraft);
            } catch (ValidationException) {
                continue;
            }
            $type = $aircraft->type;
            $total = $price['attributes']['total'];
            $hourly = $aircraft->effectiveHourlyPrice();
            $isLocal = $this->baseMatchesRoute($aircraft, $stops);
            $snapshotBase = $price['attributes']['snapshot']['base'] ?? [];
            $baseCity = $snapshotBase['city'] ?? $aircraft->base?->city ?? $aircraft->base_location;
            $baseName = $snapshotBase['name'] ?? $aircraft->base?->name ?? $aircraft->base_location;
            $ferryKm = (float) ($price['attributes']['snapshot']['ferry_km'] ?? 0);
            $ferryHours = round((float) $price['attributes']['ferry_hours'], 2);
            $minHours = (float) $aircraft->minimum_hours;
            $minBaggageKg = $aircraft->resolvedMinBaggageAllowanceKg();
            $bookingTerms = $aircraft->resolvedBookingTerms();
            $cancellationSlabs = $aircraft->resolvedCancellationSlabs();
            $cancellationPolicy = $aircraft->resolvedCancellationPolicy();

            if (! isset($types[$type->id])) {
                $types[$type->id] = [
                    'id' => $type->id,
                    'name' => $type->name,
                    'seat_capacity' => (int) ($type->seat_capacity ?? $aircraft->passenger_capacity),
                    'max_range_km' => $this->rangeKm($aircraft),
                    'hourly_price' => $hourly,
                    'estimate' => $total,
                    'currency' => $booking->currency,
                    'aircraft_count' => 1,
                    'local_base' => $isLocal,
                    'base_city' => $baseCity,
                    'base_name' => $baseName,
                    'ferry_km' => $ferryKm,
                    'ferry_hours' => $ferryHours,
                    'minimum_hours' => $minHours,
                    'min_baggage_allowance_kg' => $minBaggageKg,
                    'booking_terms' => $bookingTerms,
                    'cancellation_slabs' => $cancellationSlabs,
                    'cancellation_policy' => $cancellationPolicy,
                    'suggested' => false,
                ];

                continue;
            }

            $types[$type->id]['aircraft_count']++;
            $current = $types[$type->id];
            $shouldReplace = ($isLocal && ! $current['local_base'])
                || ($isLocal === $current['local_base'] && FlightMoney::minor($total) < FlightMoney::minor($current['estimate']));

            if ($shouldReplace) {
                $types[$type->id] = [
                    ...$current,
                    'hourly_price' => $hourly,
                    'estimate' => $total,
                    'local_base' => $isLocal,
                    'base_city' => $baseCity,
                    'base_name' => $baseName,
                    'ferry_km' => $ferryKm,
                    'ferry_hours' => $ferryHours,
                    'minimum_hours' => $minHours,
                    'min_baggage_allowance_kg' => $minBaggageKg,
                    'booking_terms' => $bookingTerms,
                    'cancellation_slabs' => $cancellationSlabs,
                    'cancellation_policy' => $cancellationPolicy,
                ];
            }
        }
        $types = array_values($types);
        usort($types, fn (array $a, array $b): int => [
            ! $a['local_base'],
            $a['seat_capacity'],
            FlightMoney::minor($a['estimate']),
        ] <=> [
            ! $b['local_base'],
            $b['seat_capacity'],
            FlightMoney::minor($b['estimate']),
        ]);
        if ($types !== []) {
            $types[0]['suggested'] = true;
        }

        return $types;
    }

    /**
     * Unsaved booking used to evaluate a journey before the customer submits it.
     *
     * @param  array<string, mixed>  $journey
     */
    public function draft(array $journey): JsrBooking
    {
        $booking = new JsrBooking([
            'booking_type' => BookingType::Quotation,
            'aviation_service_id' => $journey['aviation_service_id'] ?? null,
            'trip_type' => $journey['trip_type'] ?? 'one-way',
            'departure_at' => $journey['departure_at'] instanceof Carbon ? $journey['departure_at'] : Carbon::parse($journey['departure_at']),
            'return_at' => $journey['return_at'] ?? null,
            'passengers' => (int) $journey['passengers'],
            'passenger_weight_kg' => $journey['passenger_weight_kg'] ?? 0,
            'baggage_kg' => $journey['baggage_kg'] ?? 0,
            'currency' => 'INR',
        ]);
        $booking->setStops($journey['stops']);
        if ($booking->aviation_service_id) {
            $booking->setRelation('service', AviationService::query()->find($booking->aviation_service_id));
        }

        return $booking;
    }

    /**
     * Helicopter type the customer should start with for an aircraft linked from elsewhere (?aircraft_id=).
     */
    public function typeForAircraft(?int $aircraftId): ?AircraftType
    {
        return $aircraftId ? Aircraft::query()->find($aircraftId)?->type : null;
    }
}
