<?php

namespace Tests\Feature\Money;

use App\Enums\DepositStatus;
use App\Enums\TransactionType;
use App\Models\DepositRequest;
use App\Models\PaymentQrCode;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DepositFlowTest extends MoneyFlowTestCase
{
    /**
     * A valid submission, so each test only states what it changes.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'amount' => '2500.50',
            'reference' => 'UTR123456789',
            'payer_name' => 'Asha Rao',
            'payer_upi_id' => 'asha@okhdfc',
        ], $overrides);
    }

    protected function submit(array $overrides = []): DepositRequest
    {
        $this->asCustomer()
            ->postJson('/api/deposits', $this->payload($overrides))
            ->assertCreated();

        return DepositRequest::latest('id')->first();
    }

    public function test_the_active_qr_is_served_to_customers(): void
    {
        Storage::fake('public');

        $old = PaymentQrCode::create(['path' => 'payment-qr/old.png', 'label' => 'Old']);
        $old->activate();

        $current = PaymentQrCode::create(['path' => 'payment-qr/new.png', 'label' => 'Current', 'upi_id' => 'delta@okaxis']);
        $current->activate();

        $this->asCustomer()
            ->getJson('/api/payment-qr')
            ->assertOk()
            ->assertJsonPath('data.id', $current->id)
            ->assertJsonPath('data.upi_id', 'delta@okaxis');

        // Activating one stands the others down, so customers only ever see one.
        $this->assertFalse($old->refresh()->is_active);
    }

    public function test_no_active_qr_answers_with_a_null_payload_not_an_error(): void
    {
        $this->asCustomer()
            ->getJson('/api/payment-qr')
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_submitting_a_payment_does_not_touch_the_wallet(): void
    {
        $deposit = $this->submit();

        $this->assertSame(DepositStatus::Pending, $deposit->status);
        $this->assertSame(250050, $deposit->amount_paise);
        $this->assertNull($deposit->credited_paise);

        // Nothing lands until an admin has verified it.
        $this->assertWallet($this->customer, 0, 0);
    }

    public function test_a_screenshot_is_stored_with_the_submission(): void
    {
        Storage::fake('public');

        // ->image() would need the GD extension to draw one; a file with the
        // right mime is all the `image` validation rule actually inspects.
        $this->asCustomer()
            ->postJson('/api/deposits', $this->payload([
                'screenshot' => UploadedFile::fake()->create('proof.png', 64, 'image/png'),
            ]))
            ->assertCreated();

        $deposit = DepositRequest::latest('id')->first();

        $this->assertNotNull($deposit->screenshot_path);
        Storage::disk('public')->assertExists($deposit->screenshot_path);
    }

    public function test_the_same_transaction_reference_cannot_be_claimed_twice(): void
    {
        $this->submit();

        // Even by a different account: one bank payment, one claim.
        $other = User::factory()->member()->create();

        $this->asCustomer($other)
            ->postJson('/api/deposits', $this->payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('reference');
    }

    public function test_approving_credits_the_wallet_and_writes_a_ledger_row(): void
    {
        $deposit = $this->submit();

        $this->actingAs($this->admin)
            ->post("/deposits/{$deposit->id}/approve", ['amount' => '2500.50'])
            ->assertRedirect(route('deposits.index'));

        $this->assertWallet($this->customer, 250050, 0);

        $deposit->refresh();
        $this->assertSame(DepositStatus::Approved, $deposit->status);
        $this->assertSame(250050, $deposit->credited_paise);
        $this->assertTrue($this->admin->is($deposit->reviewer));

        $entry = WalletTransaction::latest('id')->first();
        $this->assertSame(TransactionType::Deposit, $entry->type);
        $this->assertSame(250050, $entry->amount_paise);
        $this->assertSame(250050, $entry->balance_after_paise);
        $this->assertTrue($deposit->is($entry->source));
    }

    public function test_an_admin_can_credit_a_different_amount_than_was_claimed(): void
    {
        $deposit = $this->submit();

        // The bank statement wins over what the customer typed.
        $this->actingAs($this->admin)
            ->post("/deposits/{$deposit->id}/approve", ['amount' => '2000']);

        $this->assertWallet($this->customer, 200000, 0);
        $this->assertSame(200000, $deposit->refresh()->credited_paise);
    }

    public function test_approving_twice_credits_the_wallet_only_once(): void
    {
        $deposit = $this->submit();

        $this->actingAs($this->admin)
            ->post("/deposits/{$deposit->id}/approve", ['amount' => '2500.50']);

        // The second click — a double submit, a stale tab, or another admin
        // working the same queue — must not move money again.
        $this->actingAs($this->admin)
            ->post("/deposits/{$deposit->id}/approve", ['amount' => '2500.50'])
            ->assertSessionHas('error');

        $this->assertWallet($this->customer, 250050, 0);
        $this->assertSame(1, WalletTransaction::where('type', TransactionType::Deposit)->count());
    }

    public function test_rejecting_records_a_reason_and_moves_no_money(): void
    {
        $deposit = $this->submit();

        $this->actingAs($this->admin)
            ->post("/deposits/{$deposit->id}/reject", ['admin_note' => 'No matching payment found.'])
            ->assertRedirect(route('deposits.index'));

        $deposit->refresh();
        $this->assertSame(DepositStatus::Rejected, $deposit->status);
        $this->assertSame('No matching payment found.', $deposit->admin_note);

        $this->assertWallet($this->customer, 0, 0);
    }

    public function test_a_rejected_deposit_cannot_then_be_approved(): void
    {
        $deposit = $this->submit();

        $this->actingAs($this->admin)
            ->post("/deposits/{$deposit->id}/reject", ['admin_note' => 'Not found.']);

        $this->actingAs($this->admin)
            ->post("/deposits/{$deposit->id}/approve", ['amount' => '2500.50'])
            ->assertSessionHas('error');

        $this->assertWallet($this->customer, 0, 0);
        $this->assertSame(DepositStatus::Rejected, $deposit->refresh()->status);
    }

    public function test_a_customer_only_sees_their_own_deposits(): void
    {
        $this->submit();

        $other = User::factory()->member()->create();

        $this->asCustomer($other)
            ->getJson('/api/deposits')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_a_customer_cannot_reach_the_admin_deposit_queue(): void
    {
        $this->actingAs($this->customer)->get('/deposits')->assertForbidden();
    }

    public function test_a_manager_can_watch_the_queue_but_not_approve(): void
    {
        $deposit = $this->submit();
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->get('/deposits')->assertOk();

        $this->actingAs($manager)
            ->post("/deposits/{$deposit->id}/approve", ['amount' => '2500.50'])
            ->assertForbidden();

        $this->assertWallet($this->customer, 0, 0);
    }
}
