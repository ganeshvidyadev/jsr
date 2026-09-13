<?php

namespace Database\Factories;

use App\Models\FlightAssignment;
use App\Models\FlightQuotation;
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
            'flight_quotation_id' => FlightQuotation::factory(),
            'operator_id' => fn (array $attributes): int => FlightQuotation::findOrFail($attributes['flight_quotation_id'])->aircraft->operator_id,
            'status' => 'pending', 'expires_at' => now()->addDays(2),
        ];
    }
}
