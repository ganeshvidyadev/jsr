<?php

namespace Database\Seeders;

use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\AviationService;
use App\Models\Location;
use App\Models\Operator;
use Illuminate\Database\Seeder;

class DemoFleetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $airport = Location::query()->updateOrCreate(
            ['code' => 'DEL-DEMO'],
            ['name' => 'Indira Gandhi International Airport', 'city' => 'Delhi', 'state' => 'Delhi', 'country' => 'India', 'latitude' => 28.5562, 'longitude' => 77.1000, 'location_type' => 'airport', 'landing_permission_required' => false, 'landing_approved' => true, 'is_active' => true, 'formatted_address' => 'Indira Gandhi International Airport, New Delhi'],
        );
        Location::query()->updateOrCreate(
            ['code' => 'JAI-DEMO'],
            ['name' => 'Jaipur International Airport', 'city' => 'Jaipur', 'state' => 'Rajasthan', 'country' => 'India', 'latitude' => 26.8242, 'longitude' => 75.8122, 'location_type' => 'airport', 'landing_permission_required' => false, 'landing_approved' => true, 'is_active' => true, 'formatted_address' => 'Jaipur International Airport, Jaipur'],
        );

        $operator = Operator::query()->firstOrCreate(
            ['operator_number' => 'OP-DEMO-FLEET'],
            ['company_name' => 'JSR Aviation Demo Fleet', 'contact_person' => 'Operations desk', 'phone' => '+91 8595941674', 'email' => 'jsraviation85@gmail.com', 'country' => 'India', 'status' => 'verified', 'base_location' => 'Delhi NCR', 'operating_regions' => ['Delhi', 'Delhi NCR', 'Haryana', 'Rajasthan', 'India'], 'notes' => 'Demo seed data for local quotation workflow testing. Replace with operator-verified fleet and DGCA documents before production use.'],
        );

        $services = AviationService::query()->where('is_active', true)->get();
        $specifications = [
            'Robinson R44' => [4, 650, 200, 45000, 2], 'Airbus H125' => [5, 630, 240, 65000, 2], 'Airbus H130' => [6, 610, 250, 80000, 2], 'Agusta A109S' => [6, 950, 285, 120000, 2], 'Leonardo AW109' => [6, 950, 285, 130000, 2], 'Bell 206' => [4, 670, 205, 55000, 2], 'Bell 407' => [6, 600, 245, 75000, 2], 'Sikorsky S-76' => [12, 760, 285, 180000, 2],
        ];
        foreach ($specifications as $model => [$capacity, $range, $speed, $hourly, $crew]) {
            $type = AircraftType::query()->where('name', $model)->firstOrFail();
            $type->update(['seat_capacity' => $capacity, 'max_range_km' => $range]);
            $aircraft = Aircraft::query()->firstOrNew(['registration_number' => 'DEMO-'.strtoupper(substr(md5($model), 0, 6))]);
            $aircraft->fill(['operator_id' => $operator->id, 'aircraft_type_id' => $type->id, 'passenger_capacity' => $capacity, 'crew_capacity' => $crew, 'base_location' => $airport->name, 'base_location_id' => $airport->id, 'range_km' => $range, 'cruise_speed_kmh' => $speed, 'baggage_capacity' => 'Configurable; verify with operator', 'year' => null, 'description' => $model.' demo aircraft record. Replace with operator-supplied specification and DGCA documents.', 'hourly_price' => $hourly.'.00', 'minimum_hours' => '2.00', 'maximum_passenger_weight_kg' => ($capacity * 90).'.00', 'maximum_baggage_kg' => ($capacity * 10).'.00', 'images' => [], 'status' => 'active']);
            $aircraft->save();
            $aircraft->services()->syncWithoutDetaching($services->modelKeys());
        }
    }
}
