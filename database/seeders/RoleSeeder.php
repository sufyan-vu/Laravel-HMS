<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'super_admin',
                'display_name' => 'Super Administrator',
                'description' => 'Full system access and configuration authority.',
            ],
            [
                'name' => 'hospital_admin',
                'display_name' => 'Hospital Administrator',
                'description' => 'Manages hospital-wide operations and users.',
            ],
            [
                'name' => 'management',
                'display_name' => 'Hospital Management',
                'description' => 'Views and oversees hospital operations and reports.',
            ],
            [
                'name' => 'department_head',
                'display_name' => 'Department Head',
                'description' => 'Oversees activities within an assigned department.',
            ],
            [
                'name' => 'inventory_officer',
                'display_name' => 'Inventory Officer',
                'description' => 'Manages inventory and stock operations.',
            ],
            [
                'name' => 'maintenance_supervisor',
                'display_name' => 'Maintenance Supervisor',
                'description' => 'Assigns and supervises maintenance work.',
            ],
            [
                'name' => 'technician',
                'display_name' => 'Technician',
                'description' => 'Receives and completes assigned maintenance tasks.',
            ],
            [
                'name' => 'reporting_staff',
                'display_name' => 'Reporting Staff',
                'description' => 'Submits reports and maintenance complaints.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['name' => $role['name']],
                [
                    'display_name' => $role['display_name'],
                    'description' => $role['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}
