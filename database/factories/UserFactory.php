<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'mobile_number' => fake()->unique()->numerify('9#########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Attach the given roles, creating them if the seeder has not run.
     */
    public function withRoles(string ...$names): static
    {
        return $this->afterCreating(function (User $user) use ($names) {
            $ids = collect($names)->map(fn (string $name) => Role::firstOrCreate(
                ['name' => $name],
                ['label' => Str::headline($name)]
            )->id);

            $user->roles()->sync($ids);

            // Refresh the relation so role checks in the same test see it.
            $user->load('roles');
        });
    }

    /**
     * A user with full administrative access.
     */
    public function admin(): static
    {
        return $this->withRoles(Role::ADMIN);
    }

    /**
     * A user with read-only access to the user directory.
     */
    public function manager(): static
    {
        return $this->withRoles(Role::MANAGER);
    }

    /**
     * A plain user with no panel privileges.
     */
    public function member(): static
    {
        return $this->withRoles(Role::USER);
    }

    /**
     * An employee: signs in through the API but is not a customer.
     */
    public function employee(): static
    {
        return $this->withRoles(Role::EMPLOYEE);
    }
}
