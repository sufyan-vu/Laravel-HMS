<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Super Administrator receives every registered permission.
        $superAdmin = Role::where('name', 'super_admin')->firstOrFail();

        $superAdmin->permissions()->syncWithoutDetaching(
            Permission::pluck('id')->all()
        );

        // Initial permission assignments for other roles.
        $rolePermissions = [

            'hospital_admin' => [
                'dashboard.view',
                'users.view',
                'users.create',
                'users.update',
                'users.deactivate',
                'roles.view',
                'roles.assign',
                'departments.view',
                'departments.create',
                'departments.update',
                'inventory.view',
                'inventory.create',
                'inventory.update',
                'inventory.transfer',
                'inventory.issue',
                'inventory.receive',
                'maintenance.view',
                'maintenance.submit',
                'maintenance.assign',
                'maintenance.update',
                'maintenance.complete',
                'maintenance.verify',
                'reports.view',
                'reports.export',
                'audit.view',
                'locations.view',
                'locations.create',
                'locations.update',
                'inventory.categories.view',
                'inventory.categories.create',
                'inventory.categories.update',
            ],

            'management' => [
                'dashboard.view',
                'departments.view',
                'inventory.view',
                'maintenance.view',
                'reports.view',
                'reports.export',
                'audit.view',
                'locations.view',
                'inventory.categories.view',
            ],

            'department_head' => [
                'dashboard.view',
                'departments.view',
                'inventory.view',
                'maintenance.view',
                'maintenance.submit',
                'reports.view',
                'locations.view',
                'inventory.categories.view',
            ],

            'inventory_officer' => [
                'dashboard.view',
                'departments.view',
                'inventory.view',
                'inventory.create',
                'inventory.update',
                'inventory.transfer',
                'inventory.issue',
                'inventory.receive',
                'reports.view',
                'reports.export',
                'locations.view',
                'inventory.categories.view',
                'inventory.categories.create',
                'inventory.categories.update',
            ],

            'maintenance_supervisor' => [
                'dashboard.view',
                'departments.view',
                'inventory.view',
                'maintenance.view',
                'maintenance.submit',
                'maintenance.assign',
                'maintenance.update',
                'maintenance.complete',
                'maintenance.verify',
                'reports.view',
                'locations.view',
                'inventory.categories.view',
            ],

            'technician' => [
                'dashboard.view',
                'maintenance.view',
                'maintenance.update',
                'maintenance.complete',
            ],

            'reporting_staff' => [
                'dashboard.view',
                'maintenance.view',
                'maintenance.submit',
            ],
        ];

        foreach ($rolePermissions as $roleName => $permissionNames) {

            $role = Role::where('name', $roleName)->firstOrFail();

            $permissionIds = Permission::whereIn(
                'name',
                $permissionNames
            )->pluck('id')->all();

            $role->permissions()->syncWithoutDetaching($permissionIds);
        }
    }
}
