<?php

namespace Tests\Feature\Money;

use App\Enums\TransactionType;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WalletTransaction;

class WalletAdjustmentTest extends MoneyFlowTestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'direction' => 'credit',
            'amount' => '1000',
            'reason' => 'Goodwill payment for the outage',
        ], $overrides);
    }

    public function test_the_wallet_page_renders_with_its_ledger(): void
    {
        $this->fund($this->customer, 500000);

        $this->actingAs($this->admin)
            ->get("/users/{$this->customer->id}/wallet")
            ->assertOk()
            ->assertSee($this->customer->name)
            ->assertSee('5,000.00')
            ->assertSee('Manual adjustment')
            ->assertSee('Adjust this wallet');
    }

    public function test_an_admin_can_add_money_by_hand(): void
    {
        $this->actingAs($this->admin)
            ->post("/users/{$this->customer->id}/wallet", $this->payload())
            ->assertRedirect(route('wallets.show', $this->customer));

        $this->assertWallet($this->customer, 100000, 0);

        $entry = WalletTransaction::latest('id')->first();
        $this->assertSame(TransactionType::Adjustment, $entry->type);
        $this->assertSame(100000, $entry->amount_paise);
        $this->assertSame('Goodwill payment for the outage', $entry->description);

        // The ledger records who did it, which is the whole point of requiring
        // a reason on this form.
        $this->assertTrue($this->admin->is($entry->performer));
    }

    public function test_an_admin_can_take_money_out(): void
    {
        $this->fund($this->customer, 500000);

        $this->actingAs($this->admin)
            ->post("/users/{$this->customer->id}/wallet", $this->payload([
                'direction' => 'debit',
                'amount' => '1500',
                'reason' => 'Reversing duplicate credit for UTR123456',
            ]));

        $this->assertWallet($this->customer, 350000, 0);
        $this->assertSame(-150000, WalletTransaction::latest('id')->first()->amount_paise);
    }

    public function test_a_debit_cannot_take_money_that_is_held(): void
    {
        $this->fund($this->customer, 500000);

        // Commit the lot to a trading run, so nothing is spendable.
        $this->asCustomer()->postJson('/api/trading/start')->assertCreated();

        $this->actingAs($this->admin)
            ->post("/users/{$this->customer->id}/wallet", $this->payload([
                'direction' => 'debit',
                'amount' => '1000',
            ]))
            ->assertSessionHas('error');

        // Balance and hold both untouched.
        $this->assertWallet($this->customer, 500000, 500000);
    }

    public function test_a_debit_cannot_push_the_wallet_below_zero(): void
    {
        $this->fund($this->customer, 50000);

        $this->actingAs($this->admin)
            ->post("/users/{$this->customer->id}/wallet", $this->payload([
                'direction' => 'debit',
                'amount' => '900',
            ]))
            ->assertSessionHas('error');

        $this->assertWallet($this->customer, 50000, 0);
    }

    public function test_a_reason_is_required(): void
    {
        $this->actingAs($this->admin)
            ->post("/users/{$this->customer->id}/wallet", $this->payload(['reason' => '']))
            ->assertSessionHasErrors('reason');

        $this->assertWallet($this->customer, 0, 0);
    }

    public function test_a_zero_amount_is_refused(): void
    {
        $this->actingAs($this->admin)
            ->post("/users/{$this->customer->id}/wallet", $this->payload(['amount' => '0']))
            ->assertSessionHasErrors('amount');

        $this->assertSame(0, WalletTransaction::count());
    }

    public function test_the_adjustment_shows_on_the_customers_own_ledger(): void
    {
        $this->actingAs($this->admin)
            ->post("/users/{$this->customer->id}/wallet", $this->payload());

        // The customer sees it through the same API as any other movement.
        $this->asCustomer()
            ->getJson('/api/wallet/transactions')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'adjustment')
            ->assertJsonPath('data.0.type_label', 'Manual adjustment')
            ->assertJsonPath('data.0.amount', '₹1,000.00');
    }

    public function test_a_manager_can_read_a_wallet_but_not_move_money(): void
    {
        $this->fund($this->customer, 500000);
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)
            ->get("/users/{$this->customer->id}/wallet")
            ->assertOk()
            ->assertSee('Read-only')
            ->assertDontSee('Apply adjustment');

        $this->actingAs($manager)
            ->post("/users/{$this->customer->id}/wallet", $this->payload())
            ->assertForbidden();

        $this->assertWallet($this->customer, 500000, 0);
    }

    public function test_a_role_without_the_view_permission_is_shut_out(): void
    {
        $manager = User::factory()->manager()->create();

        Role::where('name', Role::MANAGER)->first()->permissions()->detach();

        $this->actingAs($manager->fresh())
            ->get("/users/{$this->customer->id}/wallet")
            ->assertForbidden();
    }

    public function test_a_customer_cannot_reach_the_wallet_screens(): void
    {
        $this->actingAs($this->customer)
            ->get("/users/{$this->customer->id}/wallet")
            ->assertForbidden();
    }

    public function test_the_seeded_admin_role_grants_both_wallet_permissions(): void
    {
        $this->assertTrue($this->admin->hasPermission(Permission::WALLET_VIEW));
        $this->assertTrue($this->admin->hasPermission(Permission::WALLET_ADJUST));
    }
}
