<?php

namespace Database\Factories;

use App\Models\Operator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Operator>
 */
class OperatorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'operator_number' => 'OP-'.fake()->unique()->numerify('######'), 'company_name' => fake()->company(), 'contact_person' => fake()->name(), 'phone' => fake()->numerify('9#########'), 'email' => fake()->unique()->companyEmail(), 'country' => 'India', 'status' => 'pending-verification',
        ];
    }
}
