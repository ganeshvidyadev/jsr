<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_user_without_dashboard_permission_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertForbidden();
    }

    public function test_operations_role_has_operational_but_not_financial_permissions(): void
    {
        $user = User::factory()->create();
        $user->assignRole(UserRole::Operations->value);

        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->assertTrue($user->can(Permission::ManageCharterRequests->value));
        $this->assertFalse($user->can(Permission::ManagePayments->value));
    }

    public function test_super_admin_bypasses_individual_permission_checks(): void
    {
        $user = User::factory()->create();
        $user->assignRole(UserRole::SuperAdmin->value);

        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->assertTrue($user->can(Permission::ManageUsers->value));
    }
}
