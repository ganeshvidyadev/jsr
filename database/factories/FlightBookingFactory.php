<?php

namespace Database\Factories;

use App\Enums\FlightStatus;
use App\Models\FlightBooking;
use App\Models\FlightPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FlightBooking>
 */
class FlightBookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'flight_payment_id' => FlightPayment::factory()->state(['paid_at' => now(), 'status' => 'PAYMENT_SUCCESSFUL']),
            'flight_quotation_id' => fn (array $attributes): int => FlightPayment::findOrFail($attributes['flight_payment_id'])->flight_quotation_id,
            'number' => 'FB-'.fake()->unique()->uuid(), 'invoice_number' => 'INV-'.fake()->unique()->uuid(), 'status' => FlightStatus::OperationalConfirmationPending,
            'company_snapshot' => ['company_name' => 'Test Brokerage'],
        ];
    }
}
