<?php

namespace Tests\Feature;

use App\Enums\OperatorStatus;
use App\Enums\UserRole;
use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\Operator;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperatorAircraftManagementFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, MasterDataSeeder::class]);
    }

    private function operatorPayload(): array
    {
        return ['company_name' => 'Rotor Wings India', 'contact_person' => 'Operations Desk', 'phone' => '+919999999999', 'email' => 'ops@rotorwings.test', 'country' => 'India', 'operating_regions_text' => "Delhi\nRajasthan"];
    }

    public function test_operator_detail_renders_aircraft_and_verification_controls_for_authorized_roles(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(UserRole::Admin->value);
        $operations = User::factory()->create();
        $operations->assignRole(UserRole::Operations->value);
        $operator = Operator::factory()->create(['status' => OperatorStatus::PendingVerification]);

        $this->actingAs($admin)->get(route('admin.operators.show', $operator))
            ->assertOk()->assertSee($operator->company_name)
            ->assertSee('No aircraft registered.')->assertSee('Verify operator');
        $this->actingAs($operations)->get(route('admin.operators.show', $operator))
            ->assertOk()->assertDontSee('Verify operator');

        $aircraft = Aircraft::factory()->create(['operator_id' => $operator->id]);
        $operator->update(['status' => OperatorStatus::Verified]);
        $this->actingAs($admin)->get(route('admin.operators.show', $operator))
            ->assertOk()->assertSee($aircraft->registration_number)
            ->assertSee($aircraft->type->name)->assertDontSee('Verify operator');
    }

    public function test_operations_can_create_operator_but_cannot_verify_it(): void
    {
        $operations = User::factory()->create();
        $operations->assignRole(UserRole::Operations->value);

        $this->actingAs($operations)->post(route('admin.operators.store'), $this->operatorPayload())->assertRedirect();
        $operator = Operator::query()->firstOrFail();
        $this->assertSame(OperatorStatus::PendingVerification, $operator->status);
        $this->assertSame(['Delhi', 'Rajasthan'], $operator->operating_regions);
        $this->actingAs($operations)->patch(route('admin.operators.verify', $operator), ['notes' => 'Documents checked'])->assertForbidden();
    }

    public function test_admin_can_explicitly_verify_operator_with_history(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(UserRole::Admin->value);
        $operator = Operator::factory()->create(['status' => OperatorStatus::PendingVerification]);

        $this->actingAs($admin)->patch(route('admin.operators.verify', $operator), ['notes' => 'DGCA and insurance records checked'])->assertRedirect();
        $operator->refresh();
        $this->assertSame(OperatorStatus::Verified, $operator->status);
        $this->assertSame($admin->id, $operator->verified_by_user_id);
        $this->assertDatabaseHas('status_histories', ['statusable_type' => Operator::class, 'statusable_id' => $operator->id, 'to_status' => OperatorStatus::Verified->value]);
    }

    public function test_operations_can_add_aircraft_to_operator(): void
    {
        $operations = User::factory()->create();
        $operations->assignRole(UserRole::Operations->value);
        $operator = Operator::factory()->create();
        $type = AircraftType::query()->firstOrFail();

        $this->actingAs($operations)->post(route('admin.aircraft.store'), ['operator_id' => $operator->id, 'aircraft_type_id' => $type->id, 'registration_number' => 'VT-RWI', 'passenger_capacity' => 6, 'crew_capacity' => 2, 'base_location' => 'Delhi'])->assertRedirect();
        $this->assertDatabaseHas('aircraft', ['operator_id' => $operator->id, 'registration_number' => 'VT-RWI', 'passenger_capacity' => 6]);
    }

    public function test_admin_operators_index_filters_by_city(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(UserRole::Admin->value);

        $mumbaiOp = Operator::factory()->create([
            'company_name' => 'Mumbai Rotorcraft',
            'city' => 'Mumbai',
            'status' => OperatorStatus::Verified,
        ]);
        $delhiOp = Operator::factory()->create([
            'company_name' => 'Delhi Heli Services',
            'city' => 'New Delhi',
            'status' => OperatorStatus::PendingVerification,
        ]);
        $noCityOp = Operator::factory()->create([
            'company_name' => 'National Charter Co',
            'city' => null,
            'status' => OperatorStatus::Verified,
        ]);

        $this->actingAs($admin)->get(route('admin.operators.index'))
            ->assertOk()
            ->assertSee('All cities')
            ->assertSee($mumbaiOp->company_name)
            ->assertSee($delhiOp->company_name)
            ->assertSee($noCityOp->company_name);

        $this->actingAs($admin)->get(route('admin.operators.index', ['city' => 'Mumbai']))
            ->assertOk()
            ->assertSee($mumbaiOp->company_name)
            ->assertDontSee($delhiOp->company_name)
            ->assertDontSee($noCityOp->company_name)
            ->assertSee('Clear');

        $this->actingAs($admin)->get(route('admin.operators.index', ['city' => 'new delhi', 'status' => OperatorStatus::PendingVerification->value]))
            ->assertOk()
            ->assertSee($delhiOp->company_name)
            ->assertDontSee($mumbaiOp->company_name);
    }

    public function test_admin_can_manage_operator_cancellation_policy_and_commercial_terms(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(UserRole::Admin->value);
        $accounts = User::factory()->create();
        $accounts->assignRole(UserRole::Accounts->value);

        $operator = Operator::factory()->create(['company_name' => 'Club One Air']);

        $payload = [
            'quotation_validity_days' => 7,
            'default_minimum_hours' => 2,
            'default_crew_halt_charge' => 55000,
            'default_night_halt_charge' => 75000,
            'default_baggage_allowance_kg' => 15,
            'payment_terms' => '100% advance payment required at the time of booking.',
            'cancellation_policy' => 'Weather or technical non-availability handled as per operator norms.',
            'cancellation_slabs' => [
                ['window' => '48–24 hours', 'penalty_percent' => 10],
                ['window' => '24–12 hours', 'penalty_percent' => 25],
                ['window' => '12–6 hours', 'penalty_percent' => 50],
                ['window' => 'Within 6 hours / No Show', 'penalty_percent' => 100],
                ['window' => '', 'penalty_percent' => ''],
            ],
        ];

        $this->actingAs($accounts)
            ->patch(route('admin.operators.commercial-terms.update', $operator), $payload)
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.operators.commercial-terms.update', $operator), $payload)
            ->assertRedirect(route('admin.operators.show', $operator));

        $operator->refresh();
        $this->assertSame(7, $operator->quotation_validity_days);
        $this->assertSame('2.00', $operator->default_minimum_hours);
        $this->assertSame('55000.00', $operator->default_crew_halt_charge);
        $this->assertSame('75000.00', $operator->default_night_halt_charge);
        $this->assertSame('15.00', $operator->default_baggage_allowance_kg);
        $this->assertCount(4, $operator->cancellation_slabs);
        $this->assertSame('48–24 hours', $operator->cancellation_slabs[0]['window']);
        $this->assertSame(10, $operator->cancellation_slabs[0]['penalty_percent']);

        $this->actingAs($admin)->get(route('admin.operators.show', $operator))
            ->assertOk()
            ->assertSee('48–24 hours')
            ->assertSee('10%')
            ->assertSee('Within 6 hours / No Show')
            ->assertSee('100%')
            ->assertSee('7 days');
    }

    public function test_admin_can_quick_add_and_update_aircraft_pricing_from_operator_and_aircraft_forms(): void
    {
        $operations = User::factory()->create();
        $operations->assignRole(UserRole::Operations->value);
        $accounts = User::factory()->create();
        $accounts->assignRole(UserRole::Accounts->value);

        $operator = Operator::factory()->create([
            'company_name' => 'Club One Air',
            'city' => 'Delhi',
            'base_location' => 'Delhi',
            'default_minimum_hours' => 2,
            'default_crew_halt_charge' => 55000,
            'default_night_halt_charge' => 75000,
        ]);
        $type = AircraftType::query()->firstOrFail();

        // Quick-add aircraft with indicative rate & fuel surcharge (blank registration auto-generated)
        $this->actingAs($operations)->post(route('admin.operators.quick-aircraft.store', $operator), [
            'aircraft_type_id' => $type->id,
            'passenger_capacity' => 12,
            'hourly_price' => 575000,
            'fuel_surcharge_per_hour' => 50000,
            'pricing_notes' => 'Airport handling and landing extra at actuals.',
        ])->assertRedirect(route('admin.operators.show', $operator));

        $aircraft = $operator->aircraft()->firstOrFail();
        $this->assertSame('Delhi', $aircraft->base_location);
        $this->assertSame('575000.00', $aircraft->hourly_price);
        $this->assertSame('50000.00', $aircraft->fuel_surcharge_per_hour);
        $this->assertSame('625000.00', $aircraft->effectiveHourlyPrice());
        $this->assertSame('2.00', $aircraft->minimum_hours);
        $this->assertSame('55000.00', $aircraft->crew_halt_charge);
        $this->assertSame('75000.00', $aircraft->night_halt_charge);

        // Unauthorized user cannot update pricing
        $this->actingAs($accounts)->patch(route('admin.aircraft.pricing.update', $aircraft), [
            'hourly_price' => 400000,
        ])->assertForbidden();

        // Inline pricing update
        $this->actingAs($operations)->patch(route('admin.aircraft.pricing.update', $aircraft), [
            'hourly_price' => 375000,
            'fuel_surcharge_per_hour' => 35000,
            'minimum_hours' => 2,
            'crew_halt_charge' => 55000,
            'night_halt_charge' => 75000,
        ])->assertRedirect();

        $aircraft->refresh();
        $this->assertSame('375000.00', $aircraft->hourly_price);
        $this->assertSame('35000.00', $aircraft->fuel_surcharge_per_hour);
        $this->assertSame('410000.00', $aircraft->effectiveHourlyPrice());

        // Full aircraft create form also supports pricing fields & preselected operator_id
        $this->actingAs($operations)->get(route('admin.aircraft.create', ['operator_id' => $operator->id]))
            ->assertOk()
            ->assertSee('Commercial Pricing');

        $this->actingAs($operations)->post(route('admin.aircraft.store'), [
            'operator_id' => $operator->id,
            'aircraft_type_id' => $type->id,
            'registration_number' => 'VT-COA',
            'passenger_capacity' => 8,
            'crew_capacity' => 2,
            'hourly_price' => 375000,
            'fuel_surcharge_per_hour' => 35000,
            'minimum_hours' => 2,
            'crew_halt_charge' => 55000,
            'night_halt_charge' => 75000,
        ])->assertRedirect();

        $this->assertDatabaseHas('aircraft', [
            'registration_number' => 'VT-COA',
            'hourly_price' => 375000,
            'fuel_surcharge_per_hour' => 35000,
        ]);
    }

    public function test_admin_aircraft_index_filters_by_search_operator_type_base_location_and_status(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(UserRole::Admin->value);

        $opOne = Operator::factory()->create(['company_name' => 'Club One Air']);
        $opTwo = Operator::factory()->create(['company_name' => 'Himalayan Heli']);

        $types = AircraftType::query()->orderBy('id')->take(2)->get();
        $typeOne = $types[0];
        $typeTwo = $types[1] ?? $types[0];

        $falcon = Aircraft::factory()->create([
            'operator_id' => $opOne->id,
            'aircraft_type_id' => $typeOne->id,
            'registration_number' => 'VT-COA1',
            'base_location' => 'Delhi',
            'status' => 'active',
        ]);
        $bell = Aircraft::factory()->create([
            'operator_id' => $opTwo->id,
            'aircraft_type_id' => $typeTwo->id,
            'registration_number' => 'VT-HML2',
            'base_location' => 'Mumbai',
            'status' => 'maintenance',
        ]);

        $this->actingAs($admin)->get(route('admin.aircraft.index'))
            ->assertOk()
            ->assertSee('All operators')
            ->assertSee('All models')
            ->assertSee('All base locations')
            ->assertSee($falcon->registration_number)
            ->assertSee($bell->registration_number);

        $this->actingAs($admin)->get(route('admin.aircraft.index', ['search' => 'Club One']))
            ->assertOk()
            ->assertSee($falcon->registration_number)
            ->assertDontSee($bell->registration_number)
            ->assertSee('Clear');

        $this->actingAs($admin)->get(route('admin.aircraft.index', ['operator_id' => $opTwo->id, 'status' => 'maintenance']))
            ->assertOk()
            ->assertSee($bell->registration_number)
            ->assertDontSee($falcon->registration_number);

        $this->actingAs($admin)->get(route('admin.aircraft.index', ['aircraft_type_id' => $typeOne->id, 'base_location' => 'delhi']))
            ->assertOk()
            ->assertSee($falcon->registration_number)
            ->assertDontSee($bell->registration_number);
    }

    public function test_fleet_supports_capacity_minimum_billing_baggage_allowance_booking_terms_and_cancellation_policy(): void
    {
        $operations = User::factory()->create();
        $operations->assignRole(UserRole::Operations->value);
        $operator = Operator::factory()->create(['company_name' => 'JSR Fleet Partner']);
        $type = AircraftType::query()->firstOrFail();

        $this->actingAs($operations)->post(route('admin.aircraft.store'), [
            'operator_id' => $operator->id,
            'aircraft_type_id' => $type->id,
            'registration_number' => 'VT-JSR1',
            'passenger_capacity' => 10,
            'crew_capacity' => 2,
            'hourly_price' => 575000,
            'fuel_surcharge_per_hour' => 50000,
            'minimum_hours' => 2,
            'maximum_passenger_weight_kg' => 850,
            'min_baggage_allowance_kg' => 15,
            'maximum_baggage_kg' => 150,
            'crew_halt_charge' => 55000,
            'night_halt_charge' => 75000,
            'booking_terms' => "100% advance payment required at the time of booking.\nPayment in favour of JSR Aviation Private Limited\nQuotation validity: 6 days.",
            'cancellation_policy' => 'Force majeure weather delays handled as per DGCA norms.',
            'cancellation_slabs' => [
                ['window' => '48–24 hours', 'penalty_percent' => 10],
                ['window' => '24–12 hours', 'penalty_percent' => 25],
                ['window' => '12–6 hours', 'penalty_percent' => 50],
                ['window' => 'Within 6 hours / No Show', 'penalty_percent' => 100],
            ],
        ])->assertRedirect();

        $aircraft = Aircraft::query()->where('registration_number', 'VT-JSR1')->firstOrFail();
        $this->assertSame(10, $aircraft->passenger_capacity);
        $this->assertSame('2.00', $aircraft->minimum_hours);
        $this->assertSame('15.00', $aircraft->min_baggage_allowance_kg);
        $this->assertCount(3, $aircraft->resolvedBookingTerms());
        $this->assertCount(4, $aircraft->resolvedCancellationSlabs());

        $this->actingAs($operations)->get(route('admin.aircraft.show', $aircraft))
            ->assertOk()
            ->assertSee('Max Capacity: 10 Passengers')
            ->assertSee('Min Baggage Allowance: 15 kg / pax')
            ->assertSee('100% advance payment required at the time of booking.')
            ->assertSee('Payment in favour of JSR Aviation Private Limited')
            ->assertSee('48–24 hours')
            ->assertSee('10%')
            ->assertSee('Within 6 hours / No Show')
            ->assertSee('100%');
    }
}
