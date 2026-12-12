<?php

namespace Tests\Feature;

use App\Enums\BookingType;
use App\Enums\UserRole;
use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\AviationService;
use App\Models\JsrBooking;
use App\Models\Location;
use App\Models\Operator;
use App\Models\User;
use App\Services\FlightEstimateService;
use App\Services\FlightWorkflowService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class JsrBookingJourneyTest extends TestCase
{
    use RefreshDatabase;

    private AviationService $service;

    private Operator $operator;

    private Location $base;

    private Location $east;

    private Location $north;

    private AircraftType $small;

    private AircraftType $large;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->startOfDay()->addHours(8));
        $this->seed(RolePermissionSeeder::class);
        $this->operator = Operator::factory()->create(['status' => 'verified']);
        $this->base = Location::factory()->create(['name' => 'Base Airport', 'latitude' => 0, 'longitude' => 0, 'location_type' => 'airport']);
        $this->east = Location::factory()->create(['name' => 'East Airport', 'latitude' => 0, 'longitude' => 1, 'location_type' => 'airport']);
        $this->north = Location::factory()->create(['name' => 'North Helipad', 'latitude' => 1, 'longitude' => 1, 'location_type' => 'helipad', 'landing_approved' => true]);
        $this->service = AviationService::factory()->create(['name' => 'Charter']);
        $this->small = AircraftType::query()->create(['name' => 'Small Heli', 'seat_capacity' => 4, 'max_range_km' => 500, 'is_active' => true]);
        $this->large = AircraftType::query()->create(['name' => 'Large Heli', 'seat_capacity' => 8, 'max_range_km' => 800, 'is_active' => true]);
        $this->aircraft($this->small, 4, '100000.00');
        $this->aircraft($this->large, 8, '200000.00');
    }

    private function aircraft(AircraftType $type, int $seats, string $hourly): Aircraft
    {
        $aircraft = Aircraft::factory()->create(['operator_id' => $this->operator->id, 'aircraft_type_id' => $type->id, 'passenger_capacity' => $seats, 'hourly_price' => $hourly, 'minimum_hours' => '1.00', 'cruise_speed_kmh' => 200, 'range_km' => 1000, 'maximum_passenger_weight_kg' => $seats * 100, 'maximum_baggage_kg' => 100, 'base_location_id' => $this->base->id]);
        $aircraft->services()->attach($this->service);

        return $aircraft;
    }

    /** @return array<string, mixed> */
    private function journey(array $overrides = []): array
    {
        return [...[
            'aviation_service_id' => $this->service->id,
            'aircraft_type_id' => $this->small->id,
            'trip_type' => 'one-way',
            'stops' => [['location_id' => $this->base->id], ['location_id' => $this->east->id], ['location_id' => $this->north->id]],
            'departure_date' => now()->addDays(3)->toDateString(),
            'departure_time' => '10:00',
            'passengers' => 3,
            'passenger_weight_kg' => '250',
            'baggage_kg' => '10',
            'customer_name' => 'Asha Rao',
            'email' => 'asha@example.com',
            'mobile' => '9999999999',
        ], ...$overrides];
    }

    public function test_multi_stop_estimate_stores_every_stop_and_sums_each_leg(): void
    {
        $this->post(route('flights.store'), $this->journey())->assertRedirect();

        $booking = JsrBooking::query()->firstOrFail();
        $this->assertSame(BookingType::Quotation, $booking->booking_type);
        $this->assertSame($this->small->id, $booking->aircraft_type_id);
        $this->assertSame(['Base Airport', 'East Airport', 'North Helipad'], $booking->stops->pluck('name')->all());
        $this->assertSame('Base Airport → East Airport → North Helipad', $booking->routeLabel());

        $revision = $booking->revisions()->firstOrFail();
        $estimates = app(FlightEstimateService::class);
        $expected = $estimates->distance(['latitude' => 0, 'longitude' => 0], ['latitude' => 0, 'longitude' => 1])
            + $estimates->distance(['latitude' => 0, 'longitude' => 1], ['latitude' => 1, 'longitude' => 1]);
        $this->assertEqualsWithDelta($expected, (float) $revision->air_distance_km, 0.01);
        $this->assertCount(2, $revision->snapshot['legs_km']);
        $this->assertGreaterThan(0, (float) $revision->ferry_hours);
        $this->assertFalse($revision->permission_required);

        $this->get($booking->customerUrl())->assertOk()->assertSee('North Helipad')->assertSee('Multi-stop')->assertDontSee(FlightEstimateService::PERMISSION_EXCLUDED_NOTE);
    }

    public function test_available_types_filter_by_passengers_and_suggest_the_smallest_suitable_cabin(): void
    {
        $query = fn (int $passengers): array => [
            'aviation_service_id' => $this->service->id, 'trip_type' => 'one-way', 'departure_date' => now()->addDays(3)->toDateString(),
            'passengers' => $passengers, 'passenger_weight_kg' => 100, 'baggage_kg' => 0,
            'stops' => [['location_id' => $this->base->id], ['location_id' => $this->east->id]],
        ];

        $two = $this->getJson(route('flights.available-types', $query(2)))->assertOk()->json('types');
        $this->assertSame(['Small Heli', 'Large Heli'], array_column($two, 'name'));
        $this->assertSame('100000.00', $two[0]['hourly_price']);
        $this->assertTrue($two[0]['suggested']);
        $this->assertFalse($two[1]['suggested']);

        $this->get(route('flights.create'))
            ->assertOk()
            ->assertSee('Starting ₹')
            ->assertSee('/ hr')
            ->assertSee('Indicative price only. Final quote after operator confirmation.');

        $six = $this->getJson(route('flights.available-types', $query(6)))->assertOk()->json('types');
        $this->assertSame(['Large Heli'], array_column($six, 'name'));
        $this->assertTrue($six[0]['suggested']);

        $this->getJson(route('flights.available-types', $query(12)))->assertOk()->assertJsonPath('types', [])->assertJsonPath('message', fn ($message) => str_contains($message, 'No helicopter type'));
    }

    public function test_type_range_limits_which_helicopters_can_fly_a_long_leg(): void
    {
        $far = Location::factory()->create(['name' => 'Far Airport', 'latitude' => 0, 'longitude' => 6, 'location_type' => 'airport']);
        $types = $this->getJson(route('flights.available-types', [
            'aviation_service_id' => $this->service->id, 'trip_type' => 'one-way', 'departure_date' => now()->addDays(3)->toDateString(),
            'passengers' => 2, 'stops' => [['location_id' => $this->base->id], ['location_id' => $far->id]],
        ]))->assertOk()->json('types');

        $this->assertSame(['Large Heli'], array_column($types, 'name'));

        $this->expectException(ValidationException::class);
        app(FlightWorkflowService::class)->estimate($this->journey(['stops' => [['location_id' => $this->base->id], ['location_id' => $far->id]]]));
    }

    public function test_google_location_excludes_permission_cost_and_shows_the_note(): void
    {
        DB::table('flight_settings')->insert(['key' => 'permission_per_site', 'value' => '10000.00']);
        $this->post(route('flights.store'), $this->journey(['stops' => [
            ['location_id' => $this->base->id],
            ['name' => 'Sunrise Farmhouse', 'place_id' => 'ChIJfarm', 'formatted_address' => 'Sunrise Farmhouse, Village Road', 'latitude' => 0.5, 'longitude' => 0.5, 'city' => 'Gurugram', 'state' => 'Haryana'],
        ]]))->assertRedirect();

        $booking = JsrBooking::query()->firstOrFail();
        $stop = $booking->stops->last();
        $this->assertSame('google', $stop->source->value);
        $this->assertNull($stop->location_id);
        $this->assertTrue($stop->permission_required);
        $this->assertTrue($booking->permission_required);

        $revision = $booking->revisions()->firstOrFail();
        $this->assertTrue($revision->permission_cost_unknown);
        $this->assertSame('0.00', number_format((float) $revision->charges()->firstWhere('code', 'permission')->amount, 2, '.', ''));
        $this->get($booking->customerUrl())->assertOk()->assertSee(FlightEstimateService::PERMISSION_EXCLUDED_NOTE)->assertSee('Sunrise Farmhouse');
    }

    public function test_quote_requires_every_stop_to_be_chosen_from_a_list(): void
    {
        $this->postJson(route('flights.store'), $this->journey(['stops' => [['location_id' => $this->base->id], ['name' => 'Typed text only']]]))
            ->assertUnprocessable()->assertJsonValidationErrors(['stops.1.latitude']);
        $this->postJson(route('flights.store'), $this->journey(['stops' => [['location_id' => $this->base->id]]]))
            ->assertUnprocessable()->assertJsonValidationErrors(['stops']);
        $this->assertDatabaseCount('jsr_booking', 0);
    }

    public function test_aircraft_link_preselects_its_helicopter_type(): void
    {
        $large = Aircraft::query()->where('aircraft_type_id', $this->large->id)->firstOrFail();
        $this->get(route('flights.create', ['aircraft_id' => $large->id]))
            ->assertOk()
            ->assertSee('"preferredTypeId":'.$this->large->id, false)
            ->assertSee('Choose your flight');
    }

    public function test_admin_booking_list_shows_quotations_and_packages_from_one_table(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(UserRole::Admin->value);
        $quotation = JsrBooking::factory()->create(['reference' => 'FQ-LIST-1']);
        $package = JsrBooking::factory()->package()->create(['reference' => 'HPB-LIST-1', 'booking_number' => 'HPB-LIST-1']);

        $this->actingAs($admin)->get(route('admin.flights.index'))->assertOk()->assertSee($quotation->reference)->assertSee($package->reference);
        $this->get(route('admin.flights.index', ['type' => 'package']))->assertOk()->assertSee($package->reference)->assertDontSee($quotation->reference);
        $this->get(route('admin.package-bookings.index'))->assertRedirect('/admin/flight-requests?type=package');
        $this->get(route('admin.flights.show', $package))->assertRedirect(route('admin.package-bookings.show', $package));
    }

    public function test_admin_can_set_seat_capacity_and_range_for_a_helicopter_type(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(UserRole::Admin->value);
        $this->actingAs($admin)->get(route('admin.flights.setup'))->assertOk()->assertSee('Helicopter types')->assertSee('Small Heli');

        $this->post(route('admin.flights.aircraft-type', $this->small), ['seat_capacity' => 6, 'max_range_km' => 650, 'is_active' => 1])->assertRedirect();
        $this->assertSame([6, 650], [$this->small->fresh()->seat_capacity, $this->small->fresh()->max_range_km]);
        $this->post(route('admin.flights.aircraft-type', $this->small), ['seat_capacity' => 0, 'max_range_km' => '', 'is_active' => 1])->assertSessionHasErrors(['seat_capacity', 'max_range_km']);

        $sales = User::factory()->create();
        $sales->assignRole(UserRole::Accounts->value);
        $this->actingAs($sales)->post(route('admin.flights.aircraft-type', $this->small), ['seat_capacity' => 2, 'max_range_km' => 100, 'is_active' => 1])->assertForbidden();
    }

    public function test_vendor_sees_only_their_own_package_bookings(): void
    {
        $vendor = User::factory()->create();
        $vendor->assignRole(UserRole::Operator->value);
        $mine = Operator::factory()->create(['user_id' => $vendor->id]);
        JsrBooking::factory()->package()->create(['reference' => 'HPB-MINE', 'operator_id' => $mine->id]);
        JsrBooking::factory()->package()->create(['reference' => 'HPB-OTHER']);
        JsrBooking::factory()->create(['reference' => 'FQ-HIDDEN']);

        $this->actingAs($vendor)->get(route('admin.flights.index'))
            ->assertOk()->assertSee('HPB-MINE')->assertDontSee('HPB-OTHER')->assertDontSee('FQ-HIDDEN');
    }

    public function test_available_types_prefer_local_base_and_expose_ferry_notice_when_nearest_base_is_elsewhere(): void
    {
        $delhi = Location::factory()->create(['name' => 'Delhi Airport', 'city' => 'Delhi', 'latitude' => 28.5562, 'longitude' => 77.1000, 'location_type' => 'airport']);
        $mumbai = Location::factory()->create(['name' => 'Juhu Heliport', 'city' => 'Mumbai', 'latitude' => 19.0981, 'longitude' => 72.8338, 'location_type' => 'airport']);
        $pune = Location::factory()->create(['name' => 'Pune Airport', 'city' => 'Pune', 'latitude' => 18.5822, 'longitude' => 73.9197, 'location_type' => 'airport']);

        $delhiOnlyType = AircraftType::query()->create(['name' => 'Long Range Jet Heli', 'seat_capacity' => 6, 'max_range_km' => 1500, 'is_active' => true]);
        $delhiAircraft = Aircraft::factory()->create([
            'operator_id' => $this->operator->id,
            'aircraft_type_id' => $delhiOnlyType->id,
            'passenger_capacity' => 6,
            'hourly_price' => '100000.00',
            'minimum_hours' => '2.00',
            'cruise_speed_kmh' => 250,
            'range_km' => 1500,
            'maximum_passenger_weight_kg' => 600,
            'maximum_baggage_kg' => 100,
            'base_location_id' => $delhi->id,
        ]);
        $delhiAircraft->services()->attach($this->service);

        // Route in Mumbai -> Pune when only Delhi base is available for Long Range Jet Heli
        $response = $this->getJson(route('flights.available-types', [
            'aviation_service_id' => $this->service->id,
            'trip_type' => 'one-way',
            'departure_date' => now()->addDays(3)->toDateString(),
            'passengers' => 4,
            'stops' => [['location_id' => $mumbai->id], ['location_id' => $pune->id]],
        ]))->assertOk();

        $response->assertJsonPath('has_local_base', false)
            ->assertJsonPath('route_cities', ['Mumbai', 'Pune']);
        $this->assertContains('Delhi', $response->json('nearest_bases'));

        $jetHeli = collect($response->json('types'))->firstWhere('id', $delhiOnlyType->id);
        $this->assertNotNull($jetHeli);
        $this->assertFalse($jetHeli['local_base']);
        $this->assertSame('Delhi', $jetHeli['base_city']);
        $this->assertGreaterThan(1000, $jetHeli['ferry_km']);

        // Now add a Mumbai-based aircraft of a larger type and verify local base is prioritized first
        $mumbaiType = AircraftType::query()->create(['name' => 'Mumbai Local Heli', 'seat_capacity' => 8, 'max_range_km' => 1000, 'is_active' => true]);
        $mumbaiAircraft = Aircraft::factory()->create([
            'operator_id' => $this->operator->id,
            'aircraft_type_id' => $mumbaiType->id,
            'passenger_capacity' => 8,
            'hourly_price' => '150000.00',
            'minimum_hours' => '2.00',
            'cruise_speed_kmh' => 250,
            'range_km' => 1000,
            'maximum_passenger_weight_kg' => 800,
            'maximum_baggage_kg' => 100,
            'base_location_id' => $mumbai->id,
        ]);
        $mumbaiAircraft->services()->attach($this->service);

        $localResponse = $this->getJson(route('flights.available-types', [
            'aviation_service_id' => $this->service->id,
            'trip_type' => 'one-way',
            'departure_date' => now()->addDays(3)->toDateString(),
            'passengers' => 4,
            'stops' => [['location_id' => $mumbai->id], ['location_id' => $pune->id]],
        ]))->assertOk();

        $localResponse->assertJsonPath('has_local_base', true);
        $types = $localResponse->json('types');
        $this->assertSame('Mumbai Local Heli', $types[0]['name']);
        $this->assertTrue($types[0]['local_base']);
        $this->assertSame('Mumbai', $types[0]['base_city']);
        $this->assertTrue($types[0]['suggested']);

        // Also check breakdown shows aircraft base and ferry positioning note for non-local base
        $this->post(route('flights.store'), $this->journey([
            'aircraft_type_id' => $delhiOnlyType->id,
            'stops' => [['location_id' => $mumbai->id], ['location_id' => $pune->id]],
        ]))->assertRedirect();

        $booking = JsrBooking::query()->latest('id')->firstOrFail();
        $this->get($booking->customerUrl())
            ->assertOk()
            ->assertSee('Aircraft base: Delhi (ferry positioning applies)');
    }

    public function test_aircraft_booking_terms_and_cancellation_policy_are_visible_during_booking(): void
    {
        $aircraft = Aircraft::query()->where('aircraft_type_id', $this->small->id)->firstOrFail();
        $aircraft->update([
            'minimum_hours' => '2.00',
            'min_baggage_allowance_kg' => '15.00',
            'booking_terms' => "100% advance payment required at the time of booking.\nPayment in favour of JSR Aviation Private Limited\nQuotation validity: 6 days.",
            'cancellation_policy' => 'Subject to weather and ATC clearances.',
            'cancellation_slabs' => [
                ['window' => '48–24 hours', 'penalty_percent' => 10],
                ['window' => '24–12 hours', 'penalty_percent' => 25],
                ['window' => '12–6 hours', 'penalty_percent' => 50],
                ['window' => 'Within 6 hours / No Show', 'penalty_percent' => 100],
            ],
        ]);

        $typesResponse = $this->getJson(route('flights.available-types', [
            'aviation_service_id' => $this->service->id,
            'trip_type' => 'one-way',
            'departure_date' => now()->addDays(3)->toDateString(),
            'passengers' => 2,
            'stops' => [['location_id' => $this->base->id], ['location_id' => $this->east->id]],
        ]))->assertOk();

        $smallType = collect($typesResponse->json('types'))->firstWhere('id', $this->small->id);
        $this->assertNotNull($smallType);
        $this->assertEquals(2.0, $smallType['minimum_hours']);
        $this->assertEquals(15.0, $smallType['min_baggage_allowance_kg']);
        $this->assertContains('100% advance payment required at the time of booking.', $smallType['booking_terms']);
        $this->assertCount(4, $smallType['cancellation_slabs']);

        $this->post(route('flights.store'), $this->journey())->assertRedirect();
        $booking = JsrBooking::query()->latest('id')->firstOrFail();

        $this->get($booking->customerUrl())
            ->assertOk()
            ->assertSee('Booking Terms & Cancellation Policy')
            ->assertSee('100% advance payment required at the time of booking.')
            ->assertSee('Payment in favour of JSR Aviation Private Limited')
            ->assertSee('Quotation validity: 6 days.')
            ->assertSee('48–24 hours:')
            ->assertSee('10%')
            ->assertSee('Within 6 hours / No Show:')
            ->assertSee('100%')
            ->assertSee('Subject to weather and ATC clearances.');
    }
}
