<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AircraftType;
use App\Models\Operator;
use App\Models\User;
use App\Services\MarginService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    protected function createUser(UserRole $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole($role->value);

        return $user;
    }

    public function test_super_admin_can_change_admin_password(): void
    {
        $superAdmin = $this->createUser(UserRole::SuperAdmin);
        $admin = $this->createUser(UserRole::Admin);

        $response = $this->actingAs($superAdmin)->post(route('admin.users.password', $admin), [
            'password' => 'NewSecretPassword123!',
            'password_confirmation' => 'NewSecretPassword123!',
        ]);

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $this->assertTrue(\Hash::check('NewSecretPassword123!', $admin->fresh()->password));
    }

    public function test_admin_cannot_change_another_admin_or_super_admin_password(): void
    {
        $admin1 = $this->createUser(UserRole::Admin);
        $admin2 = $this->createUser(UserRole::Admin);
        $superAdmin = $this->createUser(UserRole::SuperAdmin);

        // Admin attempting to change another Admin's password
        $this->actingAs($admin1)->post(route('admin.users.password', $admin2), [
            'password' => 'HackedPassword123!',
            'password_confirmation' => 'HackedPassword123!',
        ])->assertForbidden();

        // Admin attempting to change Super Admin's password
        $this->actingAs($admin1)->post(route('admin.users.password', $superAdmin), [
            'password' => 'HackedPassword123!',
            'password_confirmation' => 'HackedPassword123!',
        ])->assertForbidden();
    }

    public function test_only_super_admin_can_configure_profit_margin(): void
    {
        $superAdmin = $this->createUser(UserRole::SuperAdmin);
        $admin = $this->createUser(UserRole::Admin);
        $sales = $this->createUser(UserRole::Sales);

        // Super Admin access
        $this->actingAs($superAdmin)->get(route('admin.margins.edit'))->assertOk();

        $this->actingAs($superAdmin)->put(route('admin.margins.update'), [
            'broker_margin_type' => 'percent',
            'broker_margin_value' => 15.0,
        ])->assertRedirect(route('admin.margins.edit'));

        $this->assertEquals(15.0, app(MarginService::class)->getMarginValue());

        // Admin access blocked
        $this->actingAs($admin)->get(route('admin.margins.edit'))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.margins.update'), [
            'broker_margin_type' => 'percent',
            'broker_margin_value' => 50.0,
        ])->assertForbidden();

        // Sales access blocked
        $this->actingAs($sales)->get(route('admin.margins.edit'))->assertForbidden();
    }

    public function test_sales_person_can_add_operator_and_aircraft(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $type = AircraftType::firstOrCreate(
            ['code' => 'HELI-LGT'],
            ['name' => 'Light Helicopter', 'category' => 'helicopter']
        );

        $response = $this->actingAs($sales)->post(route('admin.operators.store'), [
            'company_name' => 'Pawan Hans Regional Fleet',
            'contact_person' => 'Operations Officer',
            'email' => 'ops@pawanhans-fleet.com',
            'phone' => '+91 98765 00000',
            'nsop_permit_number' => 'NSOP-2026-999',
            'headquarters' => 'New Delhi',
            'country' => 'India',
            'is_active' => true,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('operators', ['company_name' => 'Pawan Hans Regional Fleet']);

        $operator = Operator::where('company_name', 'Pawan Hans Regional Fleet')->firstOrFail();

        $aircraftResponse = $this->actingAs($sales)->post(route('admin.aircraft.store'), [
            'operator_id' => $operator->id,
            'aircraft_type_id' => $type->id,
            'registration_number' => 'VT-JSR',
            'passenger_capacity' => 6,
            'crew_capacity' => 2,
            'status' => 'active',
        ]);

        $aircraftResponse->assertRedirect();
        $this->assertDatabaseHas('aircraft', ['registration_number' => 'VT-JSR']);
    }

    public function test_admin_user_edit_page_renders_and_updates_password_via_form_fields(): void
    {
        $superAdmin = $this->createUser(UserRole::SuperAdmin);
        $sales = $this->createUser(UserRole::Sales);

        $this->actingAs($superAdmin)
            ->get(route('admin.users.edit', $sales))
            ->assertOk()
            ->assertSee(route('admin.users.password', $sales));

        $response = $this->actingAs($superAdmin)->post(route('admin.users.password', $sales), [
            'new_password' => 'UpdatedSecret123!',
            'new_password_confirmation' => 'UpdatedSecret123!',
        ]);

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $this->assertTrue(\Hash::check('UpdatedSecret123!', $sales->fresh()->password));
    }
}
