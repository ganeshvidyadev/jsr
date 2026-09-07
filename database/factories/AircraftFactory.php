<?php

namespace Database\Factories;

use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\Operator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Aircraft>
 */
class AircraftFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'operator_id' => Operator::factory(), 'aircraft_type_id' => AircraftType::query()->firstOrCreate(['name' => 'Light Twin Engine'], ['is_active' => true])->id, 'registration_number' => 'VT-'.fake()->unique()->bothify('???'), 'passenger_capacity' => 6, 'crew_capacity' => 2, 'status' => 'active',
        ];
    }
}
