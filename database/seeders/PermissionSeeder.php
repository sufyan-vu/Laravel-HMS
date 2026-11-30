<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [

            // Dashboard
            ['name' => 'dashboard.view', 'display_name' => 'View Dashboard', 'group_name' => 'Dashboard'],

            // User Management
            ['name' => 'users.view', 'display_name' => 'View Users', 'group_name' => 'Users'],
            ['name' => 'users.create', 'display_name' => 'Create Users', 'group_name' => 'Users'],
            ['name' => 'users.update', 'display_name' => 'Update Users', 'group_name' => 'Users'],
            ['name' => 'users.deactivate', 'display_name' => 'Deactivate Users', 'group_name' => 'Users'],

            // Role and Permission Management
            ['name' => 'roles.view', 'display_name' => 'View Roles', 'group_name' => 'Access Control'],
            ['name' => 'roles.create', 'display_name' => 'Create Roles', 'group_name' => 'Access Control'],
            ['name' => 'roles.update', 'display_name' => 'Update Roles', 'group_name' => 'Access Control'],
            ['name' => 'roles.assign', 'display_name' => 'Assign Roles to Users', 'group_name' => 'Access Control'],

            // Departments
            ['name' => 'departments.view', 'display_name' => 'View Departments', 'group_name' => 'Departments'],
            ['name' => 'departments.create', 'display_name' => 'Create Departments', 'group_name' => 'Departments'],
            ['name' => 'departments.update', 'display_name' => 'Update Departments', 'group_name' => 'Departments'],
            
            // Locations
            ['name' => 'locations.view', 'display_name' => 'View Locations', 'group_name' => 'Locations'],
            ['name' => 'locations.create', 'display_name' => 'Create Locations', 'group_name' => 'Locations'],
            ['name' => 'locations.update', 'display_name' => 'Update Locations', 'group_name' => 'Locations'],
            
            // Inventory
            ['name' => 'inventory.view', 'display_name' => 'View Inventory', 'group_name' => 'Inventory'],
            ['name' => 'inventory.create', 'display_name' => 'Register Inventory Items', 'group_name' => 'Inventory'],
            ['name' => 'inventory.update', 'display_name' => 'Update Inventory Items', 'group_name' => 'Inventory'],
            ['name' => 'inventory.transfer', 'display_name' => 'Transfer Stock or Assets', 'group_name' => 'Inventory'],
            ['name' => 'inventory.issue', 'display_name' => 'Issue Stock', 'group_name' => 'Inventory'],
            ['name' => 'inventory.receive', 'display_name' => 'Receive Stock', 'group_name' => 'Inventory'],
            // Inventory Categories
            ['name' => 'inventory.categories.view','display_name' => 'View Item Categories','group_name' => 'Inventory Categories',],
            ['name' => 'inventory.categories.create','display_name' => 'Create Item Categories','group_name' => 'Inventory Categories',],
            ['name' => 'inventory.categories.update','display_name' => 'Update Item Categories','group_name' => 'Inventory Categories',],

            // Maintenance
            ['name' => 'maintenance.view', 'display_name' => 'View Maintenance Requests', 'group_name' => 'Maintenance'],
            ['name' => 'maintenance.submit', 'display_name' => 'Submit Maintenance Complaints', 'group_name' => 'Maintenance'],
            ['name' => 'maintenance.assign', 'display_name' => 'Assign Maintenance Tasks', 'group_name' => 'Maintenance'],
            ['name' => 'maintenance.update', 'display_name' => 'Update Maintenance Progress', 'group_name' => 'Maintenance'],
            ['name' => 'maintenance.complete', 'display_name' => 'Mark Tasks as Completed', 'group_name' => 'Maintenance'],
            ['name' => 'maintenance.verify', 'display_name' => 'Verify Completed Work', 'group_name' => 'Maintenance'],

            // Reports and Analytics
            ['name' => 'reports.view', 'display_name' => 'View Reports and Analytics', 'group_name' => 'Reports'],
            ['name' => 'reports.export', 'display_name' => 'Export Reports', 'group_name' => 'Reports'],

            // Audit
            ['name' => 'audit.view', 'display_name' => 'View Audit Logs', 'group_name' => 'Audit'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['name' => $permission['name']],
                [
                    'display_name' => $permission['display_name'],
                    'group_name' => $permission['group_name'],
                ]
            );
        }
    }
}
