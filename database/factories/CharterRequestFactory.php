<?php

namespace Database\Factories;

use App\Models\CharterRequest;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CharterRequest>
 */
class CharterRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'request_number' => 'HCR-'.now()->year.'-'.fake()->unique()->numerify('######'), 'customer_id' => Customer::factory(), 'trip_type' => 'one-way', 'status' => 'new', 'purpose' => 'business', 'adults' => 2, 'children' => 0, 'infants' => 0, 'total_passengers' => 2, 'currency' => 'INR', 'submitted_at' => now(),
        ];
    }
}
