<?php

namespace Tests\Feature;

use App\Enums\LocationType;
use App\Models\Location;
use Database\Seeders\CitySeeder;
use Database\Seeders\HelipadSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_locations_search_returns_matching_helipads_airports_and_cities(): void
    {
        $this->seed(CitySeeder::class);
        $this->seed(HelipadSeeder::class);

        // Search by helipad name
        $this->getJson(route('locations.search', ['q' => 'Rohini']))
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Rohini Heliport',
                'kind' => 'location',
                'badge' => 'Helipad',
            ]);

        // Search by ICAO code
        $this->getJson(route('locations.search', ['q' => 'VIDD']))
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Safdarjung Airport & Heliport',
                'code' => 'VIDD',
                'badge' => 'Airport',
            ]);

        // Search by Indian district/city without dedicated helipad row
        $this->getJson(route('locations.search', ['q' => 'Panipat']))
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Panipat',
                'kind' => 'city',
                'badge' => 'City',
            ]);

        // Empty query returns initial helipad/airport suggestions
        $response = $this->getJson(route('locations.search'));
        $response->assertOk();
        $this->assertNotEmpty($response->json());
    }

    public function test_locations_search_excludes_inactive_locations(): void
    {
        Location::factory()->create([
            'name' => 'Closed Helipad',
            'city' => 'Gurugram',
            'location_type' => LocationType::Helipad,
            'is_active' => false,
        ]);

        $this->getJson(route('locations.search', ['q' => 'Closed Helipad']))
            ->assertOk()
            ->assertJsonMissing(['name' => 'Closed Helipad']);
    }

    public function test_homepage_planner_and_old_quote_link_prefill_the_quotation_page(): void
    {
        $helipad = Location::factory()->create([
            'name' => 'Rohini Heliport',
            'city' => 'New Delhi',
            'location_type' => LocationType::Helipad,
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-helipad-search', false)
            ->assertSee('name="stops[0][location_id]"', false)
            ->assertSee('name="stops[1][location_id]"', false)
            ->assertSee('action="'.route('flights.create').'"', false);

        $response = $this->get(route('charter-request.create', [
            'origin' => 'Rohini Heliport, New Delhi',
            'origin_location_id' => $helipad->id,
            'destination' => 'Kedarnath Temple Helipad',
            'passengers' => 3,
        ]));
        $response->assertStatus(301);
        $target = $response->headers->get('Location');
        $this->assertStringStartsWith(route('flights.create'), $target);

        $this->get($target)
            ->assertOk()
            ->assertSee('"location_id":'.$helipad->id, false)
            ->assertSee('Rohini Heliport', false)
            ->assertSee('Kedarnath Temple Helipad', false)
            ->assertSee('value="3"', false);
    }
}
