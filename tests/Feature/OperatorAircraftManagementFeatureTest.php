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
}
