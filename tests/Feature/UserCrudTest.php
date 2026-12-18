<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    /**
     * A valid create/update payload, so each test only states what it changes.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'New User',
            'email' => 'new@example.com',
            'mobile_number' => '9876543210',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'roles' => [Role::where('name', Role::USER)->value('id')],
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_a_user_without_a_panel_role_cannot_reach_the_directory(): void
    {
        $member = User::factory()->member()->create();

        $this->actingAs($member)->get('/users')->assertForbidden();
        $this->actingAs($member)->get('/users/create')->assertForbidden();
    }

    public function test_a_plain_user_cannot_reach_the_panel_dashboard(): void
    {
        // The dashboard is the back office. Customers get the app instead, so
        // holding a session is no longer enough to see it.
        $member = User::factory()->member()->create();

        $this->actingAs($member)->get('/dashboard')->assertForbidden();
    }

    public function test_the_dashboard_hides_the_users_link_from_a_manager_without_the_permission(): void
    {
        $manager = User::factory()->manager()->create();

        Role::where('name', Role::MANAGER)->first()->permissions()->detach();

        $this->actingAs($manager->fresh())
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee(route('users.index'));
    }

    public function test_an_admin_sees_the_users_link_on_the_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(route('users.index'));
    }

    public function test_index_lists_users_with_their_roles(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->manager()->create(['name' => 'Jane Doe']);

        $this->actingAs($admin)
            ->get('/users')
            ->assertOk()
            ->assertSee('Jane Doe')
            ->assertSee($other->mobile_number)
            ->assertSee('Manager');
    }

    public function test_index_can_be_searched_by_mobile_number(): void
    {
        $admin = User::factory()->admin()->create();
        $match = User::factory()->member()->create(['name' => 'Findme Please', 'mobile_number' => '9123456780']);
        $miss = User::factory()->member()->create(['name' => 'Hidden Person', 'mobile_number' => '9998887770']);

        $this->actingAs($admin)
            ->get('/users?search=9123456780')
            ->assertOk()
            ->assertSee($match->name)
            ->assertDontSee($miss->name);
    }

    public function test_index_can_be_filtered_by_role(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'alice@example.com']);
        $member = User::factory()->member()->create(['email' => 'bob@example.com']);

        // Asserts on email, not name: the sidebar renders the signed-in user's
        // name on every page, so it would match regardless of the filter.
        $this->actingAs($admin)
            ->get('/users?role='.Role::USER)
            ->assertOk()
            ->assertSee($member->email)
            ->assertDontSee($admin->email);
    }

    public function test_a_manager_can_view_the_directory_but_not_change_it(): void
    {
        $manager = User::factory()->manager()->create();
        $target = User::factory()->member()->create();

        $this->actingAs($manager)->get('/users')->assertOk();

        $this->actingAs($manager)->get('/users/create')->assertForbidden();
        $this->actingAs($manager)->post('/users', $this->payload())->assertForbidden();
        $this->actingAs($manager)->get("/users/{$target->id}/edit")->assertForbidden();
        $this->actingAs($manager)->delete("/users/{$target->id}")->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }

    public function test_an_admin_can_create_a_user_with_roles(): void
    {
        $admin = User::factory()->admin()->create();
        $managerRoleId = Role::where('name', Role::MANAGER)->value('id');

        $this->actingAs($admin)
            ->post('/users', $this->payload(['roles' => [$managerRoleId]]))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/users');

        $user = User::where('email', 'new@example.com')->firstOrFail();

        $this->assertSame('New User', $user->name);
        $this->assertSame('9876543210', $user->mobile_number);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasRole(Role::MANAGER));
    }

    public function test_creating_a_user_requires_at_least_one_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from('/users/create')
            ->post('/users', $this->payload(['roles' => []]))
            ->assertSessionHasErrors('roles');

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_creating_a_user_requires_a_unique_email_and_mobile_number(): void
    {
        $admin = User::factory()->admin()->create();
        $existing = User::factory()->member()->create();

        $this->actingAs($admin)
            ->from('/users/create')
            ->post('/users', $this->payload([
                'email' => $existing->email,
                'mobile_number' => $existing->mobile_number,
            ]))
            ->assertSessionHasErrors(['email', 'mobile_number']);
    }

    public function test_an_invalid_mobile_number_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from('/users/create')
            ->post('/users', $this->payload(['mobile_number' => '12345']))
            ->assertSessionHasErrors('mobile_number');
    }

    public function test_a_user_can_be_updated_without_changing_the_password(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->member()->create(['password' => Hash::make('original-password')]);

        $this->actingAs($admin)
            ->put("/users/{$user->id}", $this->payload([
                'name' => 'Updated Name',
                'email' => 'updated@example.com',
                'mobile_number' => '9000000123',
                'password' => '',
                'password_confirmation' => '',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/users');

        $user->refresh();

        $this->assertSame('Updated Name', $user->name);
        $this->assertSame('updated@example.com', $user->email);
        $this->assertSame('9000000123', $user->mobile_number);
        $this->assertTrue(Hash::check('original-password', $user->password));
    }

    public function test_a_users_password_can_be_changed(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->member()->create();

        $this->actingAs($admin)
            ->put("/users/{$user->id}", $this->payload([
                'name' => $user->name,
                'email' => $user->email,
                'mobile_number' => $user->mobile_number,
                'password' => 'brand-new-password',
                'password_confirmation' => 'brand-new-password',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/users');

        $this->assertTrue(Hash::check('brand-new-password', $user->refresh()->password));
    }

    public function test_a_users_roles_can_be_replaced(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->member()->create();
        $managerRoleId = Role::where('name', Role::MANAGER)->value('id');

        $this->actingAs($admin)
            ->put("/users/{$user->id}", $this->payload([
                'name' => $user->name,
                'email' => $user->email,
                'mobile_number' => $user->mobile_number,
                'password' => '',
                'password_confirmation' => '',
                'roles' => [$managerRoleId],
            ]))
            ->assertSessionHasNoErrors();

        $user->load('roles');

        $this->assertTrue($user->hasRole(Role::MANAGER));
        $this->assertFalse($user->hasRole(Role::USER));
    }

    public function test_an_admin_cannot_remove_their_own_admin_role(): void
    {
        $admin = User::factory()->admin()->create();
        $memberRoleId = Role::where('name', Role::USER)->value('id');

        $this->actingAs($admin)
            ->from("/users/{$admin->id}/edit")
            ->put("/users/{$admin->id}", $this->payload([
                'name' => $admin->name,
                'email' => $admin->email,
                'mobile_number' => $admin->mobile_number,
                'password' => '',
                'password_confirmation' => '',
                'roles' => [$memberRoleId],
            ]))
            ->assertSessionHasErrors('roles');

        $this->assertTrue($admin->load('roles')->isAdmin());
    }

    public function test_a_user_can_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->member()->create();

        $this->actingAs($admin)
            ->delete("/users/{$user->id}")
            ->assertRedirect('/users');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_deleting_a_user_also_clears_their_role_assignments(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->manager()->create();

        $this->actingAs($admin)->delete("/users/{$user->id}");

        $this->assertDatabaseMissing('role_user', ['user_id' => $user->id]);
    }

    public function test_a_user_can_not_delete_their_own_account_from_the_crud(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete("/users/{$admin->id}")
            ->assertRedirect('/users')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
