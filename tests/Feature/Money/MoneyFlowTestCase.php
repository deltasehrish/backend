<?php

namespace Tests\Feature\Money;

use App\Enums\TransactionType;
use App\Models\User;
use App\Models\Wallet;
use App\Services\WalletService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Shared setup for the deposit, trading and withdrawal flows: they all need
 * seeded roles, a customer with a token, and a way to put money in a wallet.
 */
abstract class MoneyFlowTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        $this->customer = User::factory()->member()->create();
        $this->admin = User::factory()->admin()->create();
    }

    /**
     * Act as the customer over the JSON API.
     */
    protected function asCustomer(?User $user = null): static
    {
        $token = auth('api')->login($user ?? $this->customer);

        return $this->withHeader('Authorization', "Bearer {$token}");
    }

    /**
     * Put money in a wallet without going through the deposit flow, for tests
     * that are about what happens next.
     */
    protected function fund(User $user, int $paise): Wallet
    {
        $wallet = $user->ensureWallet();

        app(WalletService::class)->credit($wallet, $paise, TransactionType::Adjustment, null, $this->admin, 'Test fixture');

        return $wallet->refresh();
    }

    /**
     * Assert a wallet holds exactly these amounts.
     */
    protected function assertWallet(User $user, int $balance, int $locked): void
    {
        $wallet = $user->ensureWallet()->refresh();

        $this->assertSame($balance, $wallet->balance_paise, 'Unexpected wallet balance.');
        $this->assertSame($locked, $wallet->locked_paise, 'Unexpected held amount.');
    }
}
