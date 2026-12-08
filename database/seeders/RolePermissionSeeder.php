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

        $adminPermissions = array_filter(
            PermissionEnum::cases(),
            fn (PermissionEnum $p): bool => ! in_array($p, [PermissionEnum::ChangeAdminPassword, PermissionEnum::ManageMargins], true)
        );

        $rolePermissions = [
            UserRole::SuperAdmin->value => $this->values(PermissionEnum::cases()),
            UserRole::Admin->value => $this->values($adminPermissions),
            UserRole::Operations->value => $this->values([PermissionEnum::ViewDashboard, PermissionEnum::ManageCustomers, PermissionEnum::ManageOperators, PermissionEnum::ManageAircraft, PermissionEnum::ManageLocations, PermissionEnum::ManageCharterRequests, PermissionEnum::ManageOperatorQuotes, PermissionEnum::ManageCustomerQuotes, PermissionEnum::ManageBookings, PermissionEnum::ConfirmOperatorBooking, PermissionEnum::ManageDocuments, PermissionEnum::ManagePackages, PermissionEnum::ManageCommunications]),
            UserRole::Sales->value => $this->values([PermissionEnum::ViewDashboard, PermissionEnum::ManageCustomers, PermissionEnum::ManageOperators, PermissionEnum::ManageAircraft, PermissionEnum::ManageCharterRequests, PermissionEnum::ManageOperatorQuotes, PermissionEnum::ManageCustomerQuotes, PermissionEnum::ManageCrm, PermissionEnum::ManagePackages]),
            UserRole::Accounts->value => $this->values([PermissionEnum::ViewDashboard, PermissionEnum::ManagePayments, PermissionEnum::ManageInvoices, PermissionEnum::ManageRefunds, PermissionEnum::ViewFinancials]),
            UserRole::Operator->value => $this->values([PermissionEnum::ViewDashboard, PermissionEnum::ManageAircraft, PermissionEnum::ConfirmOperatorBooking, PermissionEnum::ManagePackages]),
            UserRole::Customer->value => [PermissionEnum::ViewDashboard->value],
        ];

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
