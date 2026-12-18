<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
        ]);

        $adminEmails = [
            'admin@deltaglobal.test' => '9000000000',
            'admin@deltaglobal.com'  => '9000000001',
            'admin@admin.com'        => '9000000002',
        ];

        $adminRoleIds = Role::where('name', Role::ADMIN)->pluck('id');

        foreach ($adminEmails as $email => $mobile) {
            $admin = User::firstOrNew(['email' => $email]);
            $admin->fill([
                'name' => 'Delta Admin',
                'mobile_number' => $mobile,
                'password' => 'password',
            ]);
            $admin->email_verified_at = now();
            $admin->save();
            $admin->roles()->sync($adminRoleIds);
        }
    }
}
