<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    protected function permissionId(string $name): int
    {
        return Permission::where('name', $name)->value('id');
    }

    public function test_guests_cannot_reach_the_roles_screen(): void
    {
        $this->get('/roles')->assertRedirect('/login');
    }

    public function test_a_user_without_the_view_permission_is_denied(): void
    {
        $member = User::factory()->member()->create();

        $this->actingAs($member)->get('/roles')->assertForbidden();
    }

    public function test_an_admin_sees_every_role_and_its_permissions(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/roles')
            ->assertOk()
            ->assertSee('Administrator')
            ->assertSee('Manager')
            ->assertSee('Create users')
            ->assertSee('Manage roles');
    }

    public function test_a_manager_can_view_roles_but_not_edit_them(): void
    {
        $manager = User::factory()->manager()->create();
        $role = Role::where('name', Role::USER)->firstOrFail();

        $this->actingAs($manager)->get('/roles')->assertOk();
        $this->actingAs($manager)->get("/roles/{$role->id}/edit")->assertForbidden();
        $this->actingAs($manager)->get('/roles/create')->assertForbidden();
    }

    public function test_granting_a_permission_immediately_widens_access(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();
        $managerRole = Role::where('name', Role::MANAGER)->firstOrFail();

        // A manager cannot create users to begin with.
        $this->actingAs($manager)->get('/users/create')->assertForbidden();

        // The admin grants "Create users" to the Manager role.
        $this->actingAs($admin)
            ->put("/roles/{$managerRole->id}", [
                'label' => $managerRole->label,
                'description' => $managerRole->description,
                'permissions' => [
                    $this->permissionId(Permission::USERS_VIEW),
                    $this->permissionId(Permission::USERS_CREATE),
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/roles');

        // The same manager can now reach the create screen.
        $this->actingAs($manager->fresh())->get('/users/create')->assertOk();
    }

    public function test_revoking_a_permission_immediately_narrows_access(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();
        $managerRole = Role::where('name', Role::MANAGER)->firstOrFail();

        $this->actingAs($manager)->get('/users')->assertOk();

        $this->actingAs($admin)
            ->put("/roles/{$managerRole->id}", [
                'label' => $managerRole->label,
                'permissions' => [],
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($manager->fresh())->get('/users')->assertForbidden();
    }

    public function test_the_admin_role_must_keep_the_manage_roles_permission(): void
    {
        $admin = User::factory()->admin()->create();
        $adminRole = Role::where('name', Role::ADMIN)->firstOrFail();

        $this->actingAs($admin)
            ->from("/roles/{$adminRole->id}/edit")
            ->put("/roles/{$adminRole->id}", [
                'label' => $adminRole->label,
                'permissions' => [$this->permissionId(Permission::USERS_VIEW)],
            ])
            ->assertSessionHasErrors('permissions');

        $this->assertTrue($adminRole->fresh()->permissions->contains('name', Permission::ROLES_MANAGE));
    }

    public function test_a_role_can_be_created_with_permissions(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/roles', [
                'label' => 'Support Agent',
                'description' => 'Handles customer queries.',
                'permissions' => [$this->permissionId(Permission::USERS_VIEW)],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/roles');

        $role = Role::where('name', 'support-agent')->firstOrFail();

        $this->assertSame('Support Agent', $role->label);
        $this->assertTrue($role->permissions->contains('name', Permission::USERS_VIEW));
    }

    public function test_the_admin_role_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $adminRole = Role::where('name', Role::ADMIN)->firstOrFail();

        $this->actingAs($admin)
            ->delete("/roles/{$adminRole->id}")
            ->assertRedirect('/roles')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('roles', ['id' => $adminRole->id]);
    }

    public function test_a_role_still_held_by_users_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->manager()->create();
        $managerRole = Role::where('name', Role::MANAGER)->firstOrFail();

        $this->actingAs($admin)
            ->delete("/roles/{$managerRole->id}")
            ->assertRedirect('/roles')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('roles', ['id' => $managerRole->id]);
    }

    public function test_an_unused_role_can_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $role = Role::create(['name' => 'temp', 'label' => 'Temp', 'description' => null]);

        $this->actingAs($admin)
            ->delete("/roles/{$role->id}")
            ->assertRedirect('/roles');

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_deleting_a_role_clears_its_permission_grants(): void
    {
        $admin = User::factory()->admin()->create();
        $role = Role::create(['name' => 'temp', 'label' => 'Temp', 'description' => null]);
        $role->permissions()->sync([$this->permissionId(Permission::USERS_VIEW)]);

        $this->actingAs($admin)->delete("/roles/{$role->id}");

        $this->assertDatabaseMissing('permission_role', ['role_id' => $role->id]);
    }

    public function test_permissions_accumulate_across_multiple_roles(): void
    {
        $user = User::factory()->withRoles(Role::MANAGER, Role::USER)->create();

        $this->assertTrue($user->hasPermission(Permission::USERS_VIEW));
        $this->assertFalse($user->hasPermission(Permission::USERS_DELETE));
    }
}
