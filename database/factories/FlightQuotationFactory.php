<?php

namespace Database\Factories;

use App\Enums\FlightStatus;
use App\Models\Aircraft;
use App\Models\AviationService;
use App\Models\FlightQuotation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FlightQuotation>
 */
class FlightQuotationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => 'FQ-'.fake()->unique()->uuid(),
            'aviation_service_id' => AviationService::factory(),
            'aircraft_id' => Aircraft::factory(),
            'customer_name' => fake()->name(), 'email' => fake()->safeEmail(), 'mobile' => '9999999999',
            'trip_type' => 'one-way', 'pickup' => ['location_id' => 1, 'place_id' => null, 'formatted_address' => 'Delhi Airport', 'latitude' => 28.5562, 'longitude' => 77.1, 'location_type' => 'airport', 'city' => 'Delhi', 'state' => 'Delhi', 'country' => 'India'],
            'dropoff' => ['location_id' => 2, 'place_id' => null, 'formatted_address' => 'Jaipur Airport', 'latitude' => 26.8242, 'longitude' => 75.8122, 'location_type' => 'airport', 'city' => 'Jaipur', 'state' => 'Rajasthan', 'country' => 'India'],
            'departure_at' => now()->addWeek(), 'passengers' => 4, 'passenger_weight_kg' => '280.00', 'baggage_kg' => '20.00', 'currency' => 'INR', 'status' => FlightStatus::Draft,
        ];
    }
}
