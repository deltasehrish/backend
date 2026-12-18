<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the roles the panel ships with.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => Role::ADMIN,
                'label' => 'Administrator',
                'description' => 'Full access, including creating, editing and deleting users.',
            ],
            [
                'name' => Role::MANAGER,
                'label' => 'Manager',
                'description' => 'Can view the user directory but not change it.',
            ],
            [
                'name' => Role::USER,
                'label' => 'User',
                'description' => 'Can sign in and manage their own profile only.',
            ],
            [
                'name' => Role::EMPLOYEE,
                'label' => 'Employee',
                'description' => 'Signs in to the app like a customer, but cannot use any customer features.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
