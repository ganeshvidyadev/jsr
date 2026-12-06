<?php

namespace Database\Factories;

use App\Models\FlightAssignment;
use App\Models\JsrBooking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FlightAssignment>
 */
class FlightAssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jsr_booking_id' => JsrBooking::factory(),
            'operator_id' => fn (array $attributes): int => JsrBooking::findOrFail($attributes['jsr_booking_id'])->aircraft->operator_id,
            'status' => 'pending', 'expires_at' => now()->addDays(2),
        ];
    }
}
