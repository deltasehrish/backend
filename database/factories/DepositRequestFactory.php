<?php

namespace Database\Factories;

use App\Enums\DepositStatus;
use App\Models\DepositRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DepositRequest>
 */
class DepositRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'amount_paise' => fake()->numberBetween(1, 5000) * 100,
            'reference' => 'UTR'.fake()->unique()->numerify('##########'),
            'payer_name' => fake()->name(),
            'payer_upi_id' => fake()->userName().'@okhdfc',
            'paid_at' => now()->subHour(),
            'status' => DepositStatus::Pending,
        ];
    }
}
