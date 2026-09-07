<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->city().' Helipad', 'city' => fake()->city(), 'state' => fake()->state(), 'country' => 'India', 'location_type' => 'helipad', 'is_active' => true,
        ];
    }
}
