<?php

namespace Tests\Feature\Money;

use App\Enums\TransactionType;
use App\Enums\WithdrawalStatus;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\WithdrawalRequest;

class WithdrawalFlowTest extends MoneyFlowTestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'amount' => '1500',
            'name' => 'Asha Rao',
            'email' => 'asha@example.com',
            'mobile_number' => '9876543210',
            'upi_id' => 'asha@okhdfc',
        ], $overrides);
    }

    protected function request(array $overrides = []): WithdrawalRequest
    {
        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload($overrides))
            ->assertCreated();

        return WithdrawalRequest::latest('id')->first();
    }

    public function test_requesting_a_payout_holds_the_money_immediately(): void
    {
        $this->fund($this->customer, 500000);

        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.amount_paise', 150000)
            ->assertJsonPath('data.is_open', true)
            ->assertJsonPath('wallet.available_paise', 350000);

        $this->assertWallet($this->customer, 500000, 150000);

        $entry = WalletTransaction::latest('id')->first();
        $this->assertSame(TransactionType::WithdrawalLock, $entry->type);
        $this->assertSame(0, $entry->amount_paise);
    }

    public function test_a_payout_larger_than_the_available_balance_is_refused(): void
    {
        $this->fund($this->customer, 100000);

        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload(['amount' => '1500']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('amount');

        $this->assertSame(0, WithdrawalRequest::count());
        $this->assertWallet($this->customer, 100000, 0);
    }

    public function test_two_payouts_cannot_draw_on_the_same_rupees(): void
    {
        $this->fund($this->customer, 200000);

        $this->request(['amount' => '1500']);

        // Only ₹500 is left unheld, so a second ₹1500 has to be refused.
        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload(['amount' => '1500']))
            ->assertStatus(422);

        $this->assertWallet($this->customer, 200000, 150000);
    }

    public function test_money_committed_to_trading_cannot_be_withdrawn(): void
    {
        $this->fund($this->customer, 500000);

        $this->asCustomer()->postJson('/api/trading/start')->assertCreated();

        // Everything is in play, so there is nothing to pay out.
        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('amount');
    }

    public function test_approving_leaves_the_money_held_until_it_is_paid(): void
    {
        $this->fund($this->customer, 500000);
        $withdrawal = $this->request();

        $this->actingAs($this->admin)
            ->post("/withdrawals/{$withdrawal->id}/approve")
            ->assertRedirect(route('withdrawals.show', $withdrawal));

        $this->assertSame(WithdrawalStatus::Approved, $withdrawal->refresh()->status);

        // Approval is a decision, not a transfer: nothing has left yet.
        $this->assertWallet($this->customer, 500000, 150000);
    }

    public function test_marking_it_paid_takes_the_money_out(): void
    {
        $this->fund($this->customer, 500000);
        $withdrawal = $this->request();

        $this->actingAs($this->admin)->post("/withdrawals/{$withdrawal->id}/approve");

        $this->actingAs($this->admin)
            ->post("/withdrawals/{$withdrawal->id}/pay", ['payment_reference' => 'UTR99887766'])
            ->assertRedirect(route('withdrawals.index'));

        // Hold and balance come down together — never spendable on the way out.
        $this->assertWallet($this->customer, 350000, 0);

        $withdrawal->refresh();
        $this->assertSame(WithdrawalStatus::Paid, $withdrawal->status);
        $this->assertSame('UTR99887766', $withdrawal->payment_reference);
        $this->assertTrue($this->admin->is($withdrawal->payer));
    }

    public function test_a_payout_must_be_approved_before_it_can_be_paid(): void
    {
        $this->fund($this->customer, 500000);
        $withdrawal = $this->request();

        $this->actingAs($this->admin)
            ->post("/withdrawals/{$withdrawal->id}/pay", ['payment_reference' => 'UTR99887766'])
            ->assertSessionHas('error');

        $this->assertWallet($this->customer, 500000, 150000);
    }

    public function test_paying_twice_debits_the_wallet_only_once(): void
    {
        $this->fund($this->customer, 500000);
        $withdrawal = $this->request();

        $this->actingAs($this->admin)->post("/withdrawals/{$withdrawal->id}/approve");
        $this->actingAs($this->admin)->post("/withdrawals/{$withdrawal->id}/pay", ['payment_reference' => 'UTR1']);

        $this->actingAs($this->admin)
            ->post("/withdrawals/{$withdrawal->id}/pay", ['payment_reference' => 'UTR1'])
            ->assertSessionHas('error');

        $this->assertWallet($this->customer, 350000, 0);
        $this->assertSame(1, WalletTransaction::where('type', TransactionType::WithdrawalPaid)->count());
    }

    public function test_rejecting_returns_the_money_to_the_customer(): void
    {
        $this->fund($this->customer, 500000);
        $withdrawal = $this->request();

        $this->actingAs($this->admin)
            ->post("/withdrawals/{$withdrawal->id}/reject", ['admin_note' => 'UPI ID does not match.'])
            ->assertRedirect(route('withdrawals.index'));

        $this->assertWallet($this->customer, 500000, 0);
        $this->assertSame(WithdrawalStatus::Rejected, $withdrawal->refresh()->status);
    }

    public function test_an_approved_payout_can_still_be_cancelled_before_payment(): void
    {
        $this->fund($this->customer, 500000);
        $withdrawal = $this->request();

        $this->actingAs($this->admin)->post("/withdrawals/{$withdrawal->id}/approve");

        $this->actingAs($this->admin)
            ->post("/withdrawals/{$withdrawal->id}/reject", ['admin_note' => 'Transfer failed.']);

        $this->assertWallet($this->customer, 500000, 0);
    }

    public function test_a_paid_payout_cannot_be_rejected_afterwards(): void
    {
        $this->fund($this->customer, 500000);
        $withdrawal = $this->request();

        $this->actingAs($this->admin)->post("/withdrawals/{$withdrawal->id}/approve");
        $this->actingAs($this->admin)->post("/withdrawals/{$withdrawal->id}/pay", ['payment_reference' => 'UTR1']);

        // The money is gone; refunding the hold would invent it back.
        $this->actingAs($this->admin)
            ->post("/withdrawals/{$withdrawal->id}/reject", ['admin_note' => 'Oops.'])
            ->assertSessionHas('error');

        $this->assertWallet($this->customer, 350000, 0);
    }

    public function test_an_invalid_upi_id_is_rejected(): void
    {
        $this->fund($this->customer, 500000);

        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload(['upi_id' => 'not-a-upi-id']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('upi_id');
    }

    public function test_a_customer_only_sees_their_own_payouts(): void
    {
        $this->fund($this->customer, 500000);
        $this->request();

        $other = User::factory()->member()->create();

        $this->asCustomer($other)
            ->getJson('/api/withdrawals')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_the_status_endpoint_reports_everything_waiting(): void
    {
        $this->fund($this->customer, 500000);
        $this->request();

        $this->asCustomer()
            ->getJson('/api/status')
            ->assertOk()
            ->assertJsonPath('data.is_waiting', true)
            ->assertJsonPath('data.active_trade', null)
            ->assertJsonCount(1, 'data.pending_withdrawals')
            ->assertJsonPath('data.wallet.available_paise', 350000)
            ->assertJsonPath('data.can_start_trading', true);
    }

    public function test_the_status_endpoint_is_quiet_when_nothing_is_pending(): void
    {
        $this->asCustomer()
            ->getJson('/api/status')
            ->assertOk()
            ->assertJsonPath('data.is_waiting', false)
            // Nothing in the wallet, so there is nothing to commit either.
            ->assertJsonPath('data.can_start_trading', false);
    }
}
