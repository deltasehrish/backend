<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Seed the permissions and grant the default set to each role.
     */
    public function run(): void
    {
        $permissions = [
            [
                'name' => Permission::USERS_VIEW,
                'label' => 'View users',
                'group' => 'Users',
                'description' => 'See the user directory and search it.',
            ],
            [
                'name' => Permission::USERS_CREATE,
                'label' => 'Create users',
                'group' => 'Users',
                'description' => 'Add new accounts to the panel.',
            ],
            [
                'name' => Permission::USERS_UPDATE,
                'label' => 'Edit users',
                'group' => 'Users',
                'description' => 'Change details, roles and passwords of existing users.',
            ],
            [
                'name' => Permission::USERS_DELETE,
                'label' => 'Delete users',
                'group' => 'Users',
                'description' => 'Permanently remove accounts.',
            ],
            [
                'name' => Permission::ROLES_VIEW,
                'label' => 'View roles',
                'group' => 'Roles & permissions',
                'description' => 'See the roles and what each one grants.',
            ],
            [
                'name' => Permission::ROLES_MANAGE,
                'label' => 'Manage roles',
                'group' => 'Roles & permissions',
                'description' => 'Create roles and change the permissions they grant.',
            ],
            [
                'name' => Permission::WALLET_VIEW,
                'label' => 'View wallets',
                'group' => 'Wallets',
                'description' => 'Open a customer wallet and read its transaction history.',
            ],
            [
                'name' => Permission::WALLET_ADJUST,
                'label' => 'Adjust wallets',
                'group' => 'Wallets',
                'description' => 'Add or remove money by hand, outside the deposit and trading flows.',
            ],
            [
                'name' => Permission::PAYMENTS_QR_MANAGE,
                'label' => 'Manage payment QR',
                'group' => 'Payments',
                'description' => 'Upload and activate the UPI QR code customers pay into.',
            ],
            [
                'name' => Permission::DEPOSITS_VIEW,
                'label' => 'View deposits',
                'group' => 'Payments',
                'description' => 'See the pay-in submissions customers have made.',
            ],
            [
                'name' => Permission::DEPOSITS_REVIEW,
                'label' => 'Verify deposits',
                'group' => 'Payments',
                'description' => 'Approve a payment and credit the customer wallet, or reject it.',
            ],
            [
                'name' => Permission::TRADING_VIEW,
                'label' => 'View trading requests',
                'group' => 'Trading',
                'description' => 'See which customers have committed funds to AI trading.',
            ],
            [
                'name' => Permission::TRADING_MANAGE,
                'label' => 'Run trading',
                'group' => 'Trading',
                'description' => 'Start a trading run and settle it with a profit or loss.',
            ],
            [
                'name' => Permission::WITHDRAWALS_VIEW,
                'label' => 'View withdrawals',
                'group' => 'Withdrawals',
                'description' => 'See payout requests and the UPI details attached to them.',
            ],
            [
                'name' => Permission::WITHDRAWALS_REVIEW,
                'label' => 'Approve withdrawals',
                'group' => 'Withdrawals',
                'description' => 'Approve a payout, mark it paid, or reject it.',
            ],
            [
                'name' => Permission::WITHDRAWALS_CHARGES_MANAGE,
                'label' => 'Manage withdrawal charges',
                'group' => 'Withdrawals',
                'description' => 'Create the charges customers pay before a payout, each with its own QR code.',
            ],
            [
                'name' => Permission::SETTINGS_MANAGE,
                'label' => 'Manage site settings',
                'group' => 'Settings',
                'description' => 'Update site-wide settings such as the WhatsApp support phone number.',
            ],
            [
                'name' => Permission::POPUP_QUESTIONS_MANAGE,
                'label' => 'Manage questions & answers',
                'group' => 'Settings',
                'description' => 'Create, edit and hide the questions and answers shown in the popup when the app opens.',
            ],
            [
                'name' => Permission::EMPLOYEES_VIEW,
                'label' => 'View employees',
                'group' => 'Employees',
                'description' => 'See employees, their attendance, performance warnings and incentives.',
            ],
            [
                'name' => Permission::EMPLOYEES_WARNINGS_MANAGE,
                'label' => 'Issue performance warnings',
                'group' => 'Employees',
                'description' => 'Issue performance warnings to an employee (no limit) and remove them.',
            ],
            [
                'name' => Permission::EMPLOYEES_INCENTIVES_MANAGE,
                'label' => 'Give incentives',
                'group' => 'Employees',
                'description' => 'Add incentives to an employee\'s count (no limit) and take them off.',
            ],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['name' => $permission['name']], $permission);
        }

        $this->grantDefaults();
    }

    /**
     * Give each seeded role its starting permissions. Existing grants are left
     * alone so re-seeding never undoes changes made through the panel — except
     * for the admin role, which is always kept at full access.
     */
    protected function grantDefaults(): void
    {
        $defaults = [
            Role::MANAGER => [
                Permission::USERS_VIEW,
                Permission::ROLES_VIEW,
                Permission::WALLET_VIEW,
                Permission::DEPOSITS_VIEW,
                Permission::TRADING_VIEW,
                Permission::WITHDRAWALS_VIEW,
                Permission::EMPLOYEES_VIEW,
            ],
            Role::USER => [],
            Role::EMPLOYEE => [],
        ];

        if ($admin = Role::where('name', Role::ADMIN)->first()) {
            $admin->permissions()->sync(Permission::pluck('id'));
        }

        foreach ($defaults as $roleName => $permissionNames) {
            $role = Role::where('name', $roleName)->first();

            if ($role === null || $role->permissions()->exists()) {
                continue;
            }

            $role->permissions()->sync(
                Permission::whereIn('name', $permissionNames)->pluck('id')
            );
        }
    }
}
