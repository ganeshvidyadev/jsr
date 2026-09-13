<?php

namespace Database\Factories;

use App\Models\FlightQuotation;
use App\Models\FlightRevision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FlightRevision>
 */
class FlightRevisionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'flight_quotation_id' => FlightQuotation::factory(),
            'aircraft_id' => fn (array $attributes): int => FlightQuotation::findOrFail($attributes['flight_quotation_id'])->aircraft_id,
            'number' => 1, 'kind' => 'estimate', 'air_distance_km' => '231.000', 'flight_hours' => '1.0500', 'billable_hours' => '2.0000', 'ferry_hours' => '1.0500', 'hourly_price' => '100000.00', 'total' => '305000.00', 'currency' => 'INR', 'permission_required' => false, 'snapshot' => ['service' => 'Charter', 'helicopter' => 'Twin Engine', 'registration' => 'VT-TEST'],
        ];
    }
}
