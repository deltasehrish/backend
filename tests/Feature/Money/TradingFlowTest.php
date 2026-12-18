<?php

namespace Tests\Feature\Money;

use App\Enums\TradingStatus;
use App\Enums\TransactionType;
use App\Models\TradingRequest;
use App\Models\User;
use App\Models\WalletTransaction;

class TradingFlowTest extends MoneyFlowTestCase
{
    protected function start(): TradingRequest
    {
        $this->asCustomer()->postJson('/api/trading/start')->assertCreated();

        return TradingRequest::latest('id')->first();
    }

    public function test_starting_commits_the_whole_available_balance(): void
    {
        $this->fund($this->customer, 500000);

        $this->asCustomer()
            ->postJson('/api/trading/start')
            ->assertCreated()
            ->assertJsonPath('data.amount_paise', 500000)
            ->assertJsonPath('data.is_open', true)
            // The balance is still there, it just cannot be spent.
            ->assertJsonPath('wallet.balance_paise', 500000)
            ->assertJsonPath('wallet.available_paise', 0)
            ->assertJsonPath('wallet.locked_paise', 500000);

        $this->assertWallet($this->customer, 500000, 500000);

        $entry = WalletTransaction::latest('id')->first();
        $this->assertSame(TransactionType::TradeLock, $entry->type);
        $this->assertSame(0, $entry->amount_paise);
        $this->assertSame(500000, $entry->locked_delta_paise);
    }

    public function test_starting_with_custom_amount_commits_only_that_amount(): void
    {
        $this->fund($this->customer, 500000); // ₹5,000

        $this->asCustomer()
            ->postJson('/api/trading/start', ['amount' => '1000'])
            ->assertCreated()
            ->assertJsonPath('data.amount_paise', 100000)
            ->assertJsonPath('wallet.balance_paise', 500000)
            ->assertJsonPath('wallet.available_paise', 400000)
            ->assertJsonPath('wallet.locked_paise', 100000);

        $this->assertWallet($this->customer, 500000, 100000);
    }

    public function test_starting_with_less_than_499_is_refused(): void
    {
        $this->fund($this->customer, 500000);

        $this->asCustomer()
            ->postJson('/api/trading/start', ['amount' => '498.99'])
            ->assertStatus(422);

        $this->assertSame(0, TradingRequest::count());
    }

    public function test_starting_with_more_than_available_is_refused(): void
    {
        $this->fund($this->customer, 100000); // ₹1,000

        $this->asCustomer()
            ->postJson('/api/trading/start', ['amount' => '1500'])
            ->assertStatus(422);

        $this->assertSame(0, TradingRequest::count());
    }

    public function test_starting_with_nothing_available_is_refused(): void
    {
        $this->asCustomer()
            ->postJson('/api/trading/start')
            ->assertStatus(422);

        $this->assertSame(0, TradingRequest::count());
    }

    public function test_only_one_run_can_be_open_at_a_time(): void
    {
        $this->fund($this->customer, 500000);
        $this->start();

        // Everything is already committed, so a second tap has to be refused
        // rather than opening a second run against the same rupees.
        $this->asCustomer()
            ->postJson('/api/trading/start')
            ->assertStatus(409);

        $this->assertSame(1, TradingRequest::count());
        $this->assertWallet($this->customer, 500000, 500000);
    }

    public function test_money_deposited_during_a_run_stays_spendable(): void
    {
        $this->fund($this->customer, 500000);
        $this->start();

        $this->fund($this->customer, 100000);

        // The new deposit is not swept into the running trade.
        $this->assertWallet($this->customer, 600000, 500000);
    }

    public function test_settling_a_run_releases_the_stake_and_pays_the_profit(): void
    {
        $this->fund($this->customer, 500000);
        $trade = $this->start();

        $this->actingAs($this->admin)
            ->post("/trading/{$trade->id}/start")
            ->assertRedirect(route('trading.show', $trade));

        $this->assertSame(TradingStatus::Running, $trade->refresh()->status);

        $this->actingAs($this->admin)
            ->post("/trading/{$trade->id}/complete", ['profit' => '1250.75'])
            ->assertRedirect(route('trading.index'));

        // Stake unlocked and profit credited, in one movement.
        $this->assertWallet($this->customer, 625075, 0);

        $trade->refresh();
        $this->assertSame(TradingStatus::Completed, $trade->status);
        $this->assertSame(125075, $trade->profit_paise);
        $this->assertSame(625075, $trade->returnedPaise());
    }

    public function test_a_run_can_settle_at_a_loss(): void
    {
        $this->fund($this->customer, 500000);
        $trade = $this->start();

        $this->actingAs($this->admin)->post("/trading/{$trade->id}/start");

        $this->actingAs($this->admin)
            ->post("/trading/{$trade->id}/complete", ['profit' => '-2000']);

        $this->assertWallet($this->customer, 300000, 0);
        $this->assertSame(-200000, $trade->refresh()->profit_paise);
    }

    public function test_a_loss_cannot_exceed_the_stake(): void
    {
        $this->fund($this->customer, 500000);
        $trade = $this->start();

        $this->actingAs($this->admin)->post("/trading/{$trade->id}/start");

        $this->actingAs($this->admin)
            ->post("/trading/{$trade->id}/complete", ['profit' => '-6000'])
            ->assertSessionHasErrors('profit');

        // Nothing moved, and the run is still open.
        $this->assertWallet($this->customer, 500000, 500000);
        $this->assertSame(TradingStatus::Running, $trade->refresh()->status);
    }

    public function test_a_run_cannot_be_settled_twice(): void
    {
        $this->fund($this->customer, 500000);
        $trade = $this->start();

        $this->actingAs($this->admin)->post("/trading/{$trade->id}/start");
        $this->actingAs($this->admin)->post("/trading/{$trade->id}/complete", ['profit' => '1000']);

        $this->actingAs($this->admin)
            ->post("/trading/{$trade->id}/complete", ['profit' => '1000'])
            ->assertSessionHas('error');

        // The profit landed once, not twice.
        $this->assertWallet($this->customer, 600000, 0);
        $this->assertSame(1, WalletTransaction::where('type', TransactionType::TradePayout)->count());
    }

    public function test_a_run_must_be_started_before_it_can_be_settled(): void
    {
        $this->fund($this->customer, 500000);
        $trade = $this->start();

        $this->actingAs($this->admin)
            ->post("/trading/{$trade->id}/complete", ['profit' => '1000'])
            ->assertSessionHas('error');

        $this->assertWallet($this->customer, 500000, 500000);
        $this->assertSame(TradingStatus::Pending, $trade->refresh()->status);
    }

    public function test_declining_a_pending_run_hands_the_stake_back(): void
    {
        $this->fund($this->customer, 500000);
        $trade = $this->start();

        $this->actingAs($this->admin)
            ->post("/trading/{$trade->id}/reject", ['admin_note' => 'Markets closed.'])
            ->assertRedirect(route('trading.index'));

        // Balance untouched, hold lifted, so it is spendable again.
        $this->assertWallet($this->customer, 500000, 0);
        $this->assertSame(TradingStatus::Rejected, $trade->refresh()->status);

        // And the customer can start a fresh run.
        $this->asCustomer()->postJson('/api/trading/start')->assertCreated();
    }

    public function test_a_running_run_cannot_be_declined(): void
    {
        $this->fund($this->customer, 500000);
        $trade = $this->start();

        $this->actingAs($this->admin)->post("/trading/{$trade->id}/start");

        // Once the money is in play it has to be settled, not cancelled.
        $this->actingAs($this->admin)
            ->post("/trading/{$trade->id}/reject", ['admin_note' => 'Changed my mind.'])
            ->assertSessionHas('error');

        $this->assertWallet($this->customer, 500000, 500000);
    }

    public function test_a_customer_only_sees_their_own_runs(): void
    {
        $this->fund($this->customer, 500000);
        $this->start();

        $other = User::factory()->member()->create();

        $this->asCustomer($other)
            ->getJson('/api/trading')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_a_manager_can_watch_the_queue_but_not_settle(): void
    {
        $this->fund($this->customer, 500000);
        $trade = $this->start();
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->get('/trading')->assertOk();

        $this->actingAs($manager)
            ->post("/trading/{$trade->id}/start")
            ->assertForbidden();
    }
}
