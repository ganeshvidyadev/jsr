<?php

namespace Database\Seeders;

use App\Enums\Permission as PermissionEnum;
use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionEnum::cases() as $permission) {
            Permission::findOrCreate($permission->value, 'web');
        }

        $rolePermissions = [
            UserRole::Admin->value => $this->values(PermissionEnum::cases()),
            UserRole::Operations->value => $this->values([PermissionEnum::ViewDashboard, PermissionEnum::ManageCustomers, PermissionEnum::ManageOperators, PermissionEnum::ManageAircraft, PermissionEnum::ManageLocations, PermissionEnum::ManageCharterRequests, PermissionEnum::ManageOperatorQuotes, PermissionEnum::ManageCustomerQuotes, PermissionEnum::ManageBookings, PermissionEnum::ConfirmOperatorBooking, PermissionEnum::ManageDocuments]),
            UserRole::Sales->value => $this->values([PermissionEnum::ViewDashboard, PermissionEnum::ManageCustomers, PermissionEnum::ManageCharterRequests, PermissionEnum::ManageCustomerQuotes, PermissionEnum::ManageCrm]),
            UserRole::Accounts->value => $this->values([PermissionEnum::ViewDashboard, PermissionEnum::ManagePayments, PermissionEnum::ManageInvoices, PermissionEnum::ManageRefunds, PermissionEnum::ViewFinancials]),
            UserRole::Operator->value => [PermissionEnum::ViewDashboard->value],
            UserRole::Customer->value => [PermissionEnum::ViewDashboard->value],
        ];

        Role::findOrCreate(UserRole::SuperAdmin->value, 'web');

        foreach ($rolePermissions as $roleName => $permissions) {
            Role::findOrCreate($roleName, 'web')->syncPermissions($permissions);
        }
    }

    /** @param list<PermissionEnum> $permissions
     * @return list<string>
     */
    private function values(array $permissions): array
    {
        return array_map(static fn (PermissionEnum $permission): string => $permission->value, $permissions);
    }
}
