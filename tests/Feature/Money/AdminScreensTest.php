<?php

namespace Tests\Feature\Money;

use App\Enums\TradingStatus;
use App\Enums\WithdrawalStatus;
use App\Models\DepositRequest;
use App\Models\PaymentQrCode;
use App\Models\TradingRequest;
use App\Models\WithdrawalRequest;
use Illuminate\Support\Facades\Storage;

/**
 * Renders every back-office screen for the money flows. Blade is only compiled
 * when a view is actually rendered, so without this a typo in a detail page
 * would sit undiscovered until an admin opened it.
 */
class AdminScreensTest extends MoneyFlowTestCase
{
    public function test_the_payment_qr_screen_renders_with_and_without_an_active_code(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->get('/payment-qr')->assertOk()->assertSee('No QR code is live');

        $code = PaymentQrCode::create(['path' => 'payment-qr/live.png', 'label' => 'Primary', 'upi_id' => 'delta@okaxis']);
        $code->activate();

        $this->actingAs($this->admin)
            ->get('/payment-qr')
            ->assertOk()
            ->assertSee('Primary')
            ->assertSee('delta@okaxis');
    }

    public function test_every_deposit_screen_renders(): void
    {
        $deposit = DepositRequest::factory()->for($this->customer)->create();

        $this->actingAs($this->admin)->get('/deposits')->assertOk();
        $this->actingAs($this->admin)->get("/deposits/{$deposit->id}")->assertOk()->assertSee($deposit->reference);

        // And again once it has an outcome, which swaps the action panel for a
        // summary of what was decided.
        $this->actingAs($this->admin)->post("/deposits/{$deposit->id}/approve", ['amount' => '1000']);

        $this->actingAs($this->admin)->get("/deposits/{$deposit->id}")->assertOk()->assertSee('Outcome');
    }

    public function test_every_trading_screen_renders(): void
    {
        $this->fund($this->customer, 500000);
        $this->asCustomer()->postJson('/api/trading/start');

        $trade = TradingRequest::latest('id')->first();

        $this->actingAs($this->admin)->get('/trading')->assertOk();

        // Pending: the start / decline panel.
        $this->actingAs($this->admin)->get("/trading/{$trade->id}")->assertOk()->assertSee('Start this run');

        // Running: the settle panel.
        $this->actingAs($this->admin)->post("/trading/{$trade->id}/start");
        $this->actingAs($this->admin)->get("/trading/{$trade->id}")->assertOk()->assertSee('Settle this run');

        // Completed: read-only.
        $this->actingAs($this->admin)->post("/trading/{$trade->id}/complete", ['profit' => '1500']);
        $this->actingAs($this->admin)->get("/trading/{$trade->id}")->assertOk();

        $this->assertSame(TradingStatus::Completed, $trade->refresh()->status);
    }

    public function test_every_withdrawal_screen_renders(): void
    {
        $this->fund($this->customer, 500000);

        $this->asCustomer()->postJson('/api/withdrawals', [
            'amount' => '1500',
            'name' => 'Asha Rao',
            'email' => 'asha@example.com',
            'mobile_number' => '9876543210',
            'upi_id' => 'asha@okhdfc',
        ]);

        $withdrawal = WithdrawalRequest::latest('id')->first();

        $this->actingAs($this->admin)->get('/withdrawals')->assertOk();

        // Pending: the approve / reject panel.
        $this->actingAs($this->admin)->get("/withdrawals/{$withdrawal->id}")->assertOk()->assertSee('Approve this payout');

        // Approved: the record-the-transfer panel.
        $this->actingAs($this->admin)->post("/withdrawals/{$withdrawal->id}/approve");
        $this->actingAs($this->admin)->get("/withdrawals/{$withdrawal->id}")->assertOk()->assertSee('Record the transfer');

        // Paid: read-only.
        $this->actingAs($this->admin)->post("/withdrawals/{$withdrawal->id}/pay", ['payment_reference' => 'UTR1']);
        $this->actingAs($this->admin)->get("/withdrawals/{$withdrawal->id}")->assertOk()->assertSee('UTR1');

        $this->assertSame(WithdrawalStatus::Paid, $withdrawal->refresh()->status);
    }

    public function test_the_dashboard_shows_the_queues_and_wallet_totals(): void
    {
        $this->fund($this->customer, 500000);
        DepositRequest::factory()->for($this->customer)->create();

        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Deposits to verify')
            ->assertSee('Customer wallets')
            // ₹5,000.00 across all wallets, rendered with Indian grouping.
            ->assertSee('5,000.00');
    }
}
