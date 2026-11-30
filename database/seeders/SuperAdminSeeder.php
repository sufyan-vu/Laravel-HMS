<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Role;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Change these credentials before running in production.
        $user = User::updateOrCreate(
            ['email' => 'admin@hospital.local'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('Admin@SPHQ'),
            ]
        );

        $role = Role::where('name', 'super_admin')->firstOrFail();

        $user->userRoles()->updateOrCreate(
            [
                'role_id' => $role->id,
                'department_id' => null,
                'revoked_at' => null,
            ],
            [
                'granted_by' => null,
                'granted_at' => now(),
            ]
        );
    }
}
