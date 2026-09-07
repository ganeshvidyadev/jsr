<?php

namespace Database\Factories;

use App\Models\CharterRequest;
use App\Models\CharterRequestSegment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CharterRequestSegment>
 */
class CharterRequestSegmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'charter_request_id' => CharterRequest::factory(), 'sequence' => 1, 'origin_text' => 'Mumbai', 'destination_text' => 'Pune', 'departure_date' => now()->addDays(7)->toDateString(), 'preferred_departure_time' => '09:00',
        ];
    }
}
