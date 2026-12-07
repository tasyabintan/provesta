<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $matrix = [
            'Owner' => ['dashboard.view', 'units.view', 'buyers.view', 'sales.view', 'payments.view', 'budgets.view', 'realizations.view', 'journals.view', 'reports.view'],
            'Departemen Accounting' => ['dashboard.view', 'units.view', 'units.manage', 'buyers.view', 'buyers.manage', 'screenings.manage', 'sales.view', 'sales.manage', 'installments.manage', 'payments.view', 'payments.manage', 'materials.manage', 'suppliers.manage', 'purchases.manage', 'budgets.view', 'budgets.manage', 'realizations.view', 'realizations.manage', 'journals.view', 'journals.manage', 'reports.view'],
            'Pembeli' => ['units.view', 'bookings.own', 'screenings.own', 'payments.own', 'installments.own'],
        ];
        foreach ($matrix as $roleName => $permissionNames) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            foreach ($permissionNames as $permissionName) {
                Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
            }
            $role->syncPermissions($permissionNames);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
