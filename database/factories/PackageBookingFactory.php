<?php

namespace Database\Factories;

use App\Models\HelicopterPackage;
use App\Models\Operator;
use App\Models\PackageBooking;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PackageBooking>
 */
class PackageBookingFactory extends Factory
{
    protected $model = PackageBooking::class;

    public function definition(): array
    {
        return [
            'booking_number' => 'HPB-'.date('Y').'-'.strtoupper(Str::random(6)),
            'helicopter_package_id' => HelicopterPackage::first()?->id ?? 1,
            'user_id' => User::factory(),
            'operator_id' => Operator::factory(),
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'customer_phone' => fake()->phoneNumber(),
            'origin_helipad' => 'New Delhi',
            'destination_venue' => 'Marriage Venue, Lucknow',
            'departure_date' => now()->addDays(3)->toDateString(),
            'departure_time' => '10:00 AM',
            'passengers' => 4,
            'flight_hours' => 2.0,
            'hourly_rate' => 95000.00,
            'base_amount' => 190000.00,
            'margin_amount' => 19000.00,
            'total_amount' => 209000.00,
            'status' => 'pending_vendor_approval',
            'payment_status' => 'pending',
            'special_notes' => 'Priority slot check',
        ];
    }
}
