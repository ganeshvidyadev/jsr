<?php

namespace Tests\Feature;

use App\Enums\LocationType;
use App\Models\City;
use App\Models\Location;
use App\Models\State;
use Database\Seeders\CitySeeder;
use Database\Seeders\HelipadSeeder;
use Database\Seeders\StateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StateSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_state_seeder_seeds_all_indian_states_and_union_territories_idempotently(): void
    {
        $this->seed(StateSeeder::class);
        $this->seed(StateSeeder::class);

        $this->assertSame(36, State::query()->count());
        $this->assertSame(28, State::query()->where('type', 'state')->count());
        $this->assertSame(8, State::query()->where('type', 'union_territory')->count());
        $this->assertSame(36, State::india()->active()->count());

        $this->assertDatabaseHas('states', [
            'name' => 'Haryana',
            'code' => 'HR',
            'type' => 'state',
            'country_code' => 'IN',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('states', [
            'name' => 'Delhi',
            'code' => 'DL',
            'type' => 'union_territory',
            'country_code' => 'IN',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('states', [
            'name' => 'Uttarakhand',
            'code' => 'UK',
            'type' => 'state',
            'country_code' => 'IN',
        ]);

        $this->assertDatabaseHas('states', [
            'name' => 'Dadra and Nagar Haveli and Daman and Diu',
            'code' => 'DH',
            'type' => 'union_territory',
            'country_code' => 'IN',
        ]);
    }

    public function test_city_seeder_seeds_all_indian_districts_idempotently_with_state_relations(): void
    {
        $this->seed(CitySeeder::class);
        $this->seed(CitySeeder::class);

        $this->assertSame(36, State::query()->count());
        $this->assertSame(789, City::query()->count());
        $this->assertSame(789, City::active()->count());

        $haryana = State::query()->where('code', 'HR')->firstOrFail();
        $this->assertSame(22, $haryana->cities()->count());
        $this->assertTrue($haryana->cities()->where('name', 'Gurugram')->exists());

        $kerala = State::query()->where('code', 'KL')->firstOrFail();
        $this->assertSame(14, $kerala->cities()->count());
        $this->assertTrue($kerala->cities()->where('name', 'Ernakulam')->exists());

        $delhi = State::query()->where('code', 'DL')->firstOrFail();
        $this->assertSame(11, $delhi->cities()->count());
        $this->assertTrue($delhi->cities()->where('name', 'New Delhi')->exists());

        // Same district name in different states is preserved cleanly
        $this->assertSame(2, City::query()->where('name', 'Bilaspur')->count());

        $newDelhi = City::query()->where('name', 'New Delhi')->firstOrFail();
        $this->assertSame('Delhi', $newDelhi->state->name);
    }

    public function test_helipad_seeder_seeds_all_indian_helipads_and_airports_idempotently(): void
    {
        $this->seed(HelipadSeeder::class);
        $this->seed(HelipadSeeder::class);

        $this->assertSame(96, Location::query()->count());

        $this->assertDatabaseHas('locations', [
            'name' => 'Rohini Heliport',
            'city' => 'New Delhi',
            'state' => 'Delhi',
            'country' => 'India',
            'location_type' => LocationType::Helipad->value,
            'landing_approved' => true,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('locations', [
            'name' => 'Safdarjung Airport & Heliport',
            'code' => 'VIDD',
            'state' => 'Delhi',
            'location_type' => LocationType::Airport->value,
        ]);

        $this->assertDatabaseHas('locations', [
            'name' => 'Taj Mahal Palace / Wellington Mews Helipad',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'location_type' => LocationType::PrivateLandingSite->value,
            'landing_permission_required' => true,
            'landing_approved' => false,
        ]);

        $this->assertDatabaseHas('locations', [
            'name' => 'Kedarnath Temple Helipad',
            'state' => 'Uttarakhand',
            'location_type' => LocationType::Helipad->value,
        ]);
    }
}
