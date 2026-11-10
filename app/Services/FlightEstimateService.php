<?php

namespace App\Services;

use App\Models\Aircraft;
use App\Models\FlightQuotation;
use App\Models\Location;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FlightEstimateService
{
    public const DISCLAIMER = 'This is an expected quotation based on the currently available information. The final price, helicopter availability, permissions, landing feasibility, taxes and operational charges are subject to confirmation by the helicopter operator. The final quotation may change before booking.';

    public const CHARGES = ['flying' => 'Base flying charge', 'positioning' => 'Positioning / ferry charge', 'landing' => 'Landing charges', 'airport_handling' => 'Airport handling', 'ground_handling' => 'Ground handling', 'crew' => 'Crew expenses', 'waiting' => 'Waiting / overnight expenses', 'permission' => 'Permission expenses', 'brokerage' => 'Brokerage / service fee', 'other' => 'Other operator charges', 'tax' => 'Taxes'];

    public function setting(string $key, ?string $default = null): ?string
    {
        return DB::table('flight_settings')->where('key', $key)->value('value') ?? $default;
    }

    /** @return array{place_id:?string,formatted_address:string,latitude:float,longitude:float,location_type:string,location_id:int,city:?string,state:?string,country:?string} */
    public function location(int $id): array
    {
        $location = Location::query()->where('is_active', true)->findOrFail($id);
        if ($location->latitude === null || $location->longitude === null) {
            throw ValidationException::withMessages(['pickup_id' => 'This location needs coordinates before an air estimate is available.']);
        }
        $type = $location->location_type->value;
        $approved = $type === 'airport' || ($type === 'helipad' && $location->landing_approved);

        return ['place_id' => $location->place_id, 'formatted_address' => $location->formatted_address ?: $location->name.', '.$location->city, 'latitude' => (float) $location->latitude, 'longitude' => (float) $location->longitude, 'location_type' => $approved ? ($type === 'airport' ? 'airport' : 'approved-helipad') : 'non-airport', 'location_id' => $location->id, 'city' => $location->city, 'state' => $location->state, 'country' => $location->country];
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

    public function catalog(): Builder
    {
        return Aircraft::query()->where('status', 'active')->whereNotNull('hourly_price')->where('hourly_price', '>', 0)->where('cruise_speed_kmh', '>', 0)->whereNotNull('maximum_passenger_weight_kg')->whereNotNull('maximum_baggage_kg')->whereHas('type', fn (Builder $query): Builder => $query->where('is_active', true))->whereHas('operator', fn (Builder $query): Builder => $query->where('status', 'verified'))->whereHas('base', fn (Builder $query): Builder => $query->where('is_active', true)->whereNotNull('latitude')->whereNotNull('longitude'));
    }

    public function assertEligible(Aircraft $aircraft, FlightQuotation $quotation): void
    {
        $active = $this->catalog()->whereKey($aircraft->id)->whereHas('services', fn (Builder $query): Builder => $query->where('aviation_services.id', $quotation->aviation_service_id)->where('is_active', true))->exists();
        $blocked = DB::table('aircraft_availabilities')->where('aircraft_id', $aircraft->id)->whereBetween('date', [$quotation->departure_at->toDateString(), ($quotation->return_at ?? $quotation->departure_at)->toDateString()])->where('status', '!=', 'available')->exists();
        $regions = array_map('mb_strtolower', $aircraft->operator->operating_regions ?? []);
        $covered = function (array $location) use ($regions): bool {
            return $regions === [] || count(array_intersect($regions, array_map('mb_strtolower', array_filter([$location['city'] ?? null, $location['state'] ?? null, $location['country'] ?? null])))) > 0;
        };
        if (! $active || $blocked || ! $covered($quotation->pickup) || ! $covered($quotation->dropoff)) {
            throw ValidationException::withMessages(['aircraft_id' => 'This helicopter is not eligible for the selected service, route or dates.']);
        }
        if ($quotation->passengers > $aircraft->passenger_capacity || $quotation->passenger_weight_kg > $aircraft->maximum_passenger_weight_kg || $quotation->baggage_kg > $aircraft->maximum_baggage_kg) {
            throw ValidationException::withMessages(['passengers' => 'Passenger count, total passenger weight or baggage exceeds this helicopter’s limits.']);
        }
        if ($aircraft->range_km && $this->distance($quotation->pickup, $quotation->dropoff) > $aircraft->range_km) {
            throw ValidationException::withMessages(['dropoff_id' => 'This route exceeds the helicopter range. Contact operations for a refuelling itinerary.']);
        }
    }

    /** @return array{attributes:array<string,mixed>,charges:array<string,string>} */
    public function calculate(FlightQuotation $quotation, Aircraft $aircraft): array
    {
        $this->assertEligible($aircraft, $quotation);
        $distance = $this->distance($quotation->pickup, $quotation->dropoff);
        $hours = $distance / $aircraft->cruise_speed_kmh * ($quotation->trip_type === 'round-trip' ? 2 : 1);
        $billable = max($hours, (float) $aircraft->minimum_hours);
        $base = $this->location($aircraft->base_location_id);
        $lastLocation = $quotation->trip_type === 'round-trip' ? $quotation->pickup : $quotation->dropoff;
        $ferryHours = ($this->distance($base, $quotation->pickup) + $this->distance($lastLocation, $base)) / $aircraft->cruise_speed_kmh;
        $permissionSites = ($quotation->pickup['location_type'] === 'non-airport' ? 1 : 0) + ($quotation->dropoff['location_type'] === 'non-airport' && $quotation->pickup['location_id'] !== $quotation->dropoff['location_id'] ? 1 : 0);
        $charges = [];
        foreach (self::CHARGES as $code => $label) {
            $charges[$code] = $this->setting('charge_'.$code, '0.00');
        }
        $charges['flying'] = FlightMoney::multiply((string) $aircraft->hourly_price, $billable);
        $charges['positioning'] = FlightMoney::multiply((string) $aircraft->hourly_price, $ferryHours);
        $permissionPrice = $this->setting('permission_per_site');
        $charges['permission'] = FlightMoney::multiply($permissionPrice ?? '0.00', $permissionSites);

        // Apply Super Admin broker margin if configured
        $marginVal = (float) $this->setting('broker_margin_value', '0');
        $marginType = $this->setting('broker_margin_type', 'percent');
        if ($marginVal > 0 && FlightMoney::minor($charges['brokerage']) === 0) {
            $baseCostMinor = FlightMoney::minor($charges['flying']) + FlightMoney::minor($charges['positioning']);
            if ($marginType === 'fixed') {
                $charges['brokerage'] = FlightMoney::decimal((int) round($marginVal * 100));
            } else {
                $charges['brokerage'] = FlightMoney::decimal((int) round($baseCostMinor * ($marginVal / 100.0)));
            }
        }

        $subtotal = array_sum(array_map(fn (string $code): int => $code === 'tax' ? 0 : FlightMoney::minor($charges[$code]), array_keys($charges)));
        $charges['tax'] = FlightMoney::decimal(intdiv($subtotal * (int) $this->setting('tax_basis_points', '0') + 5000, 10000));

        return ['attributes' => ['aircraft_id' => $aircraft->id, 'air_distance_km' => round($distance, 3), 'flight_hours' => round($hours, 4), 'billable_hours' => round($billable, 4), 'ferry_hours' => round($ferryHours, 4), 'hourly_price' => $aircraft->hourly_price, 'total' => FlightMoney::decimal(array_sum(array_map(FlightMoney::minor(...), $charges))), 'currency' => $quotation->currency, 'permission_required' => $permissionSites > 0, 'permission_cost_unknown' => $permissionSites > 0 && $permissionPrice === null, 'snapshot' => ['service' => $quotation->service->name, 'helicopter' => $aircraft->type->name, 'registration' => $aircraft->registration_number, 'base' => $base, 'minimum_hours' => $aircraft->minimum_hours, 'cruise_speed_kmh' => $aircraft->cruise_speed_kmh, 'passenger_capacity' => $aircraft->passenger_capacity, 'maximum_passenger_weight_kg' => $aircraft->maximum_passenger_weight_kg, 'maximum_baggage_kg' => $aircraft->maximum_baggage_kg]], 'charges' => $charges];
    }
}
