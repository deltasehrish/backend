<?php

namespace Tests\Feature\Api;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        RateLimiter::clear('taken@example.com|127.0.0.1');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Riya Patel',
            'email' => 'riya@example.com',
            'mobile_number' => '9876500011',
            'password' => 'super-secret-1',
            'password_confirmation' => 'super-secret-1',
        ], $overrides);
    }

    public function test_a_visitor_can_register_and_receives_a_token(): void
    {
        $response = $this->postJson('/api/auth/register', $this->payload());

        $response
            ->assertCreated()
            ->assertJsonStructure([
                'data' => ['id', 'name', 'email', 'mobile_number', 'roles', 'permissions'],
                'token',
                'token_type',
                'expires_in',
            ])
            ->assertJsonPath('data.email', 'riya@example.com')
            ->assertJsonPath('token_type', 'bearer');

        $this->assertNotEmpty($response->json('token'));

        $user = User::where('email', 'riya@example.com')->firstOrFail();

        $this->assertTrue($user->hasRole(Role::USER));
    }

    public function test_registration_rejects_a_duplicate_email_or_mobile(): void
    {
        $existing = User::factory()->member()->create();

        $this->postJson('/api/auth/register', $this->payload([
            'email' => $existing->email,
            'mobile_number' => $existing->mobile_number,
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'mobile_number']);
    }

    public function test_registration_rejects_a_mismatched_password_confirmation(): void
    {
        $this->postJson('/api/auth/register', $this->payload([
            'password_confirmation' => 'something-else',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_registration_rejects_an_invalid_mobile_number(): void
    {
        $this->postJson('/api/auth/register', $this->payload(['mobile_number' => '123']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('mobile_number');
    }

    public function test_a_user_can_log_in_and_receives_a_token(): void
    {
        $user = User::factory()->member()->create([
            'email' => 'known@example.com',
            'password' => Hash::make('correct-horse-1'),
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'known@example.com',
            'password' => 'correct-horse-1',
        ])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('token_type', 'bearer')
            ->assertJsonStructure(['data', 'token', 'expires_in']);
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        User::factory()->member()->create([
            'email' => 'known@example.com',
            'password' => Hash::make('correct-horse-1'),
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'known@example.com',
            'password' => 'wrong-password',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_login_does_not_reveal_whether_an_email_exists(): void
    {
        User::factory()->member()->create([
            'email' => 'known@example.com',
            'password' => Hash::make('correct-horse-1'),
        ]);

        $wrongPassword = $this->postJson('/api/auth/login', [
            'email' => 'known@example.com',
            'password' => 'nope',
        ]);

        $unknownEmail = $this->postJson('/api/auth/login', [
            'email' => 'nobody@example.com',
            'password' => 'nope',
        ]);

        $this->assertSame(
            $wrongPassword->json('errors.email'),
            $unknownEmail->json('errors.email')
        );
    }

    public function test_repeated_failed_logins_are_rate_limited(): void
    {
        User::factory()->member()->create(['email' => 'taken@example.com']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/auth/login', [
                'email' => 'taken@example.com',
                'password' => 'wrong-password',
            ])->assertStatus(422);
        }

        $this->postJson('/api/auth/login', [
            'email' => 'taken@example.com',
            'password' => 'wrong-password',
        ])
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', fn (string $message) => str_contains($message, 'seconds'));
    }

    public function test_me_returns_the_user_with_roles_and_permissions(): void
    {
        $admin = User::factory()->admin()->create();
        $token = auth('api')->login($admin);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $admin->id)
            ->assertJsonPath('data.roles.0.name', Role::ADMIN)
            ->assertJsonFragment(['permissions' => [
                Permission::USERS_VIEW,
                Permission::USERS_CREATE,
                Permission::USERS_UPDATE,
                Permission::USERS_DELETE,
                Permission::ROLES_VIEW,
                Permission::ROLES_MANAGE,
                Permission::WALLET_VIEW,
                Permission::WALLET_ADJUST,
                Permission::PAYMENTS_QR_MANAGE,
                Permission::DEPOSITS_VIEW,
                Permission::DEPOSITS_REVIEW,
                Permission::TRADING_VIEW,
                Permission::TRADING_MANAGE,
                Permission::WITHDRAWALS_VIEW,
                Permission::WITHDRAWALS_REVIEW,
            ]]);
    }

    public function test_a_plain_user_reports_no_permissions(): void
    {
        $member = User::factory()->member()->create();
        $token = auth('api')->login($member);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.permissions', []);
    }

    public function test_me_requires_a_token(): void
    {
        $this->getJson('/api/auth/me')->assertStatus(401);
    }

    public function test_me_rejects_a_garbage_token(): void
    {
        $this->withHeader('Authorization', 'Bearer not-a-real-token')
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    public function test_a_token_can_be_refreshed(): void
    {
        $user = User::factory()->member()->create();
        $token = auth('api')->login($user);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/refresh')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_logging_out_invalidates_the_token(): void
    {
        $user = User::factory()->member()->create();
        $token = auth('api')->login($user);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    public function test_api_errors_come_back_as_json_not_a_redirect(): void
    {
        // No Accept header at all: the API must still answer with JSON rather
        // than redirecting to the web login page.
        $response = $this->get('/api/auth/me');

        $response->assertStatus(401);
        $this->assertStringContainsString('application/json', (string) $response->headers->get('content-type'));
    }
}
