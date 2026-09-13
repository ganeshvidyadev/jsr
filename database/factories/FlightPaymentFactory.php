<?php

namespace Database\Factories;

use App\Models\FlightPayment;
use App\Models\FlightRevision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FlightPayment>
 */
class FlightPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'flight_revision_id' => FlightRevision::factory(),
            'flight_quotation_id' => fn (array $attributes): int => FlightRevision::findOrFail($attributes['flight_revision_id'])->flight_quotation_id,
            'reference' => 'FP-'.fake()->unique()->uuid(), 'status' => 'PAYMENT_PENDING', 'amount' => '305000.00', 'currency' => 'INR',
        ];
    }
}
