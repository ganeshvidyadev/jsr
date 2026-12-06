<?php

namespace Database\Factories;

use App\Enums\BookingType;
use App\Enums\FlightStatus;
use App\Models\Aircraft;
use App\Models\AviationService;
use App\Models\HelicopterPackage;
use App\Models\JsrBooking;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JsrBooking>
 */
class JsrBookingFactory extends Factory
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
            'booking_type' => BookingType::Quotation,
            'aviation_service_id' => AviationService::factory(),
            'aircraft_id' => Aircraft::factory(),
            'aircraft_type_id' => fn (array $attributes): ?int => Aircraft::find($attributes['aircraft_id'])?->aircraft_type_id,
            'customer_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'mobile' => '9999999999',
            'trip_type' => 'one-way',
            'pickup' => ['name' => 'Delhi Airport', 'location_id' => null, 'place_id' => null, 'formatted_address' => 'Delhi Airport', 'latitude' => 28.5562, 'longitude' => 77.1, 'location_type' => 'airport', 'source' => 'airport', 'city' => 'Delhi', 'state' => 'Delhi', 'country' => 'India'],
            'dropoff' => ['name' => 'Jaipur Airport', 'location_id' => null, 'place_id' => null, 'formatted_address' => 'Jaipur Airport', 'latitude' => 26.8242, 'longitude' => 75.8122, 'location_type' => 'airport', 'source' => 'airport', 'city' => 'Jaipur', 'state' => 'Rajasthan', 'country' => 'India'],
            'departure_at' => now()->addWeek(),
            'passengers' => 4,
            'passenger_weight_kg' => '280.00',
            'baggage_kg' => '20.00',
            'currency' => 'INR',
            'status' => FlightStatus::Draft,
        ];
    }

    public function quotation(): static
    {
        return $this->state(['booking_type' => BookingType::Quotation]);
    }

    public function package(): static
    {
        return $this->state(fn (): array => [
            'reference' => 'HPB-'.fake()->unique()->bothify('####-??????'),
            'booking_type' => BookingType::Package,
            'aviation_service_id' => null,
            'helicopter_package_id' => HelicopterPackage::query()->value('id'),
            'user_id' => User::factory(),
            'operator_id' => Operator::factory(),
            'pickup' => ['name' => 'New Delhi', 'source' => 'custom', 'location_type' => 'non-airport'],
            'dropoff' => ['name' => 'Marriage Venue, Lucknow', 'source' => 'custom', 'location_type' => 'non-airport'],
            'customer_notes' => 'Priority slot check',
            'flight_hours' => '2.00',
            'hourly_rate' => '100000.00',
            'base_amount' => '200000.00',
            'margin_amount' => '20000.00',
            'total_amount' => '220000.00',
            'status' => FlightStatus::OperatorApprovalPending,
            'payment_status' => 'pending',
        ]);
    }
}
