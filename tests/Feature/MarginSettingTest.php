<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\MarginService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarginSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function userWithRole(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role->value);

        return $user;
    }

    public function test_super_admin_can_save_the_margin_from_the_settings_form(): void
    {
        $this->actingAs($this->userWithRole(UserRole::SuperAdmin));

        $this->get(route('admin.margins.edit'))->assertOk()->assertSee('name="_method" value="PUT"', false);

        $this->put(route('admin.margins.update'), ['broker_margin_type' => 'fixed', 'broker_margin_value' => '25000'])
            ->assertRedirect(route('admin.margins.edit'));

        $margins = app(MarginService::class);
        $this->assertSame('fixed', $margins->getMarginType());
        $this->assertSame(25000.0, $margins->getMarginValue());
        $this->get(route('admin.margins.edit'))->assertSee('profit margin configuration has been saved')->assertSee('value="25000"', false);
    }

    public function test_margin_value_is_validated(): void
    {
        $this->actingAs($this->userWithRole(UserRole::SuperAdmin))
            ->put(route('admin.margins.update'), ['broker_margin_type' => 'other', 'broker_margin_value' => '-5'])
            ->assertSessionHasErrors(['broker_margin_type', 'broker_margin_value']);
    }

    public function test_only_super_admin_can_change_the_margin(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->put(route('admin.margins.update'), ['broker_margin_type' => 'percent', 'broker_margin_value' => '50'])
            ->assertForbidden();

        $this->assertSame(MarginService::DEFAULT_MARGIN_VALUE, app(MarginService::class)->getMarginValue());
    }
}
