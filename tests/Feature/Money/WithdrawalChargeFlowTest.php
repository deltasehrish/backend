<?php

namespace Tests\Feature\Money;

use App\Enums\ChargePaymentStatus;
use App\Models\User;
use App\Models\WithdrawalCharge;
use App\Models\WithdrawalChargePayment;
use App\Models\WithdrawalRequest;
use App\Support\Uploads;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class WithdrawalChargeFlowTest extends MoneyFlowTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Uploads::disk());
    }

    /**
     * Publish a charge, standing in for the admin having uploaded its QR.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function charge(array $attributes = []): WithdrawalCharge
    {
        $charge = new WithdrawalCharge(array_merge([
            'title' => 'Platform fee',
            'type' => 'fixed',
            'amount_paise' => 9900,
            'upi_id' => 'fees@okhdfc',
            'sort_order' => 0,
            'is_active' => true,
        ], $attributes));

        $charge->qr_path = 'withdrawal-charge-qr/'.uniqid().'.png';
        $charge->created_by = $this->admin->getKey();
        $charge->save();

        return $charge;
    }

    /**
     * Walk the customer through one popup: pay the charge and record the UTR.
     */
    protected function pay(WithdrawalCharge $charge, string $amount = '1500', ?User $as = null): int
    {
        $response = $this->asCustomer($as)
            ->postJson("/api/withdrawals/charges/{$charge->id}/pay", [
                'amount' => $amount,
                // Same shape as the deposit form: the reference is unique, so
                // each popup needs its own.
                'reference' => 'UTR'.$charge->getKey().'0099',
                'payer_name' => 'Asha Rao',
                'payer_upi_id' => 'asha@okhdfc',
            ])
            ->assertCreated();

        return $response->json('data.id');
    }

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

    public function test_the_popups_come_back_in_order_with_their_amounts_worked_out(): void
    {
        $this->charge(['title' => 'GST', 'type' => 'percent', 'percent' => 18, 'amount_paise' => null, 'sort_order' => 0]);
        $this->charge(['title' => 'Platform fee', 'sort_order' => 1]);

        $this->asCustomer()
            ->getJson('/api/withdrawals/charges?amount=1500')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            // GST is 18% of ₹1500, worked out against the amount being taken.
            ->assertJsonPath('data.0.title', 'GST')
            ->assertJsonPath('data.0.step', 1)
            ->assertJsonPath('data.0.amount_paise', 27000)
            ->assertJsonPath('data.0.rule', '18% of the withdrawal')
            ->assertJsonPath('data.1.title', 'Platform fee')
            ->assertJsonPath('data.1.step', 2)
            ->assertJsonPath('data.1.amount_paise', 9900)
            ->assertJsonPath('meta.step_count', 2)
            ->assertJsonPath('meta.total_paise', 36900);
    }

    public function test_a_payout_is_refused_until_every_charge_has_been_paid(): void
    {
        $this->fund($this->customer, 500000);

        $gst = $this->charge(['title' => 'GST', 'sort_order' => 0]);
        $this->charge(['title' => 'Platform fee', 'sort_order' => 1]);

        $paid = $this->pay($gst);

        // Only the first popup was completed, so the form cannot go through.
        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload(['charge_payment_ids' => [$paid]]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('charge_payment_ids');

        $this->assertSame(0, WithdrawalRequest::count());

        // The hold is never placed for a request that was going to be refused.
        $this->assertWallet($this->customer, 500000, 0);
    }

    public function test_paying_every_charge_lets_the_payout_through_and_records_them(): void
    {
        $this->fund($this->customer, 500000);

        $gst = $this->charge(['title' => 'GST', 'type' => 'percent', 'percent' => 18, 'amount_paise' => null, 'sort_order' => 0]);
        $fee = $this->charge(['title' => 'Platform fee', 'sort_order' => 1]);

        $ids = [$this->pay($gst), $this->pay($fee)];

        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload(['charge_payment_ids' => $ids]))
            ->assertCreated()
            ->assertJsonPath('data.charge_total_paise', 36900)
            ->assertJsonCount(2, 'data.charges')
            ->assertJsonPath('data.charges.0.title', 'GST')
            ->assertJsonPath('data.charges.1.title', 'Platform fee');

        $withdrawal = WithdrawalRequest::latest('id')->first();

        $this->assertSame(36900, $withdrawal->charge_total_paise);
        $this->assertSame(2, $withdrawal->chargePayments()->count());
    }

    public function test_the_charges_are_not_taken_out_of_the_payout(): void
    {
        $this->fund($this->customer, 500000);

        $fee = $this->charge();

        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload(['charge_payment_ids' => [$this->pay($fee)]]))
            ->assertCreated()
            // The charge went to its own QR, so the customer still gets ₹1500.
            ->assertJsonPath('data.amount_paise', 150000)
            ->assertJsonPath('data.charge_total_paise', 9900);

        $this->assertWallet($this->customer, 500000, 150000);
    }

    public function test_nothing_published_means_the_form_submits_as_before(): void
    {
        $this->fund($this->customer, 500000);

        $this->asCustomer()
            ->getJson('/api/withdrawals/charges?amount=1500')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.step_count', 0);

        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.charge_total_paise', 0);
    }

    public function test_a_charge_payment_cannot_be_spent_on_two_withdrawals(): void
    {
        $this->fund($this->customer, 500000);

        $fee = $this->charge();
        $paid = $this->pay($fee);

        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload(['charge_payment_ids' => [$paid]]))
            ->assertCreated();

        // The same receipt is now spent, so the second payout has nothing
        // covering its charge.
        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload(['charge_payment_ids' => [$paid]]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('charge_payment_ids');

        $this->assertSame(1, WithdrawalRequest::count());
    }

    public function test_one_customer_cannot_claim_anothers_charge_payment(): void
    {
        $other = User::factory()->member()->create();

        $this->fund($this->customer, 500000);

        $fee = $this->charge();
        $theirs = $this->pay($fee, as: $other);

        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload(['charge_payment_ids' => [$theirs]]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('charge_payment_ids');

        $this->assertSame(0, WithdrawalRequest::count());
    }

    public function test_changing_the_amount_after_paying_a_percentage_charge_is_refused(): void
    {
        $this->fund($this->customer, 500000);

        $gst = $this->charge(['title' => 'GST', 'type' => 'percent', 'percent' => 18, 'amount_paise' => null]);

        // Quoted against ₹1500, then submitted for ₹3000 — the 18% paid no
        // longer covers what is owed.
        $paid = $this->pay($gst, '1500');

        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload([
                'amount' => '3000',
                'charge_payment_ids' => [$paid],
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('amount');

        $this->assertSame(0, WithdrawalRequest::count());
    }

    public function test_a_charge_that_is_no_longer_collected_cannot_be_paid(): void
    {
        $fee = $this->charge(['is_active' => false]);

        $this->asCustomer()
            ->postJson("/api/withdrawals/charges/{$fee->id}/pay", [
                'amount' => '1500',
                'reference' => 'UTR123',
            ])
            ->assertStatus(422);

        $this->assertSame(0, WithdrawalChargePayment::count());
    }

    public function test_a_charge_can_be_paid_without_a_utr(): void
    {
        $this->fund($this->customer, 500000);

        $gst = $this->charge(['title' => 'GST', 'sort_order' => 0]);
        $fee = $this->charge(['title' => 'Platform fee', 'sort_order' => 1]);

        // Left out on one popup and sent blank on the other: both are stored
        // as "no UTR", and two of those never clash on the unique index.
        $first = $this->asCustomer()
            ->postJson("/api/withdrawals/charges/{$gst->id}/pay", ['amount' => '1500'])
            ->assertCreated()
            ->assertJsonPath('data.reference', null)
            ->json('data.id');

        $second = $this->asCustomer()
            ->postJson("/api/withdrawals/charges/{$fee->id}/pay", ['amount' => '1500', 'reference' => ''])
            ->assertCreated()
            ->json('data.id');

        $this->assertSame(2, WithdrawalChargePayment::whereNull('reference')->count());

        // And the payout still goes through on them.
        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload(['charge_payment_ids' => [$first, $second]]))
            ->assertCreated();

        $withdrawal = WithdrawalRequest::latest('id')->first();

        $this->actingAs($this->admin)
            ->get(route('withdrawals.show', $withdrawal))
            ->assertOk()
            ->assertSee('Not given');
    }

    public function test_a_utr_that_is_given_is_still_checked(): void
    {
        $fee = $this->charge();

        $this->asCustomer()
            ->postJson("/api/withdrawals/charges/{$fee->id}/pay", ['amount' => '1500', 'reference' => 'UTR1'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reference');
    }

    public function test_the_same_utr_cannot_be_used_for_two_charges(): void
    {
        $gst = $this->charge(['title' => 'GST', 'sort_order' => 0]);
        $fee = $this->charge(['title' => 'Platform fee', 'sort_order' => 1]);

        $this->asCustomer()
            ->postJson("/api/withdrawals/charges/{$gst->id}/pay", [
                'amount' => '1500',
                'reference' => 'UTR99887766',
            ])
            ->assertCreated();

        // One UPI payment, one claim — otherwise the same single payment would
        // close both popups.
        $this->asCustomer()
            ->postJson("/api/withdrawals/charges/{$fee->id}/pay", [
                'amount' => '1500',
                'reference' => 'UTR99887766',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reference');

        $this->assertSame(1, WithdrawalChargePayment::count());
    }

    public function test_the_charge_form_collects_the_same_details_as_a_deposit(): void
    {
        $fee = $this->charge();

        $this->asCustomer()
            ->postJson("/api/withdrawals/charges/{$fee->id}/pay", [
                'amount' => '1500',
                'reference' => 'UTR99887766',
                'payer_name' => 'Asha Rao',
                'payer_upi_id' => 'asha@okhdfc',
                'paid_at' => now()->subHour()->toDateString(),
            ])
            ->assertCreated()
            ->assertJsonPath('data.payer_name', 'Asha Rao')
            ->assertJsonPath('data.payer_upi_id', 'asha@okhdfc');

        $payment = WithdrawalChargePayment::sole();

        $this->assertSame('Asha Rao', $payment->payer_name);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_a_charge_cannot_be_claimed_as_paid_in_the_future(): void
    {
        $fee = $this->charge();

        $this->asCustomer()
            ->postJson("/api/withdrawals/charges/{$fee->id}/pay", [
                'amount' => '1500',
                'reference' => 'UTR99887766',
                'paid_at' => now()->addWeek()->toDateString(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('paid_at');
    }

    public function test_an_abandoned_walk_still_leaves_the_payment_on_record(): void
    {
        $fee = $this->charge();

        $this->pay($fee);

        // The customer never submitted the payout, but real money left their
        // account, so there has to be something for an admin to act on.
        $payment = WithdrawalChargePayment::sole();

        $this->assertNull($payment->withdrawal_request_id);
        $this->assertTrue($this->customer->is($payment->user));
        $this->assertSame(9900, $payment->amount_paise);

        // And the app can pick the walk back up instead of charging twice.
        $this->asCustomer()
            ->getJson('/api/withdrawals/charges?amount=1500')
            ->assertOk()
            ->assertJsonCount(1, 'meta.paid');
    }

    public function test_editing_a_charge_does_not_rewrite_what_was_already_paid(): void
    {
        $fee = $this->charge(['title' => 'Platform fee', 'amount_paise' => 9900]);

        $this->pay($fee);

        $fee->forceFill(['title' => 'Service fee', 'amount_paise' => 25000])->save();

        $payment = WithdrawalChargePayment::sole();

        $this->assertSame('Platform fee', $payment->title);
        $this->assertSame(9900, $payment->amount_paise);
    }

    public function test_an_admin_checks_each_charge_off_the_statement(): void
    {
        $this->fund($this->customer, 500000);

        $fee = $this->charge();

        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload(['charge_payment_ids' => [$this->pay($fee)]]))
            ->assertCreated();

        $withdrawal = WithdrawalRequest::latest('id')->first();
        $payment = $withdrawal->chargePayments()->sole();

        $this->assertSame(ChargePaymentStatus::Pending, $payment->status);

        $this->actingAs($this->admin)
            ->post(route('withdrawals.charges.verify', [$withdrawal, $payment]), [
                'decision' => 'verify',
                'admin_note' => 'Seen on the statement.',
            ])
            ->assertRedirect(route('withdrawals.show', $withdrawal));

        $payment->refresh();

        $this->assertSame(ChargePaymentStatus::Verified, $payment->status);
        $this->assertTrue($this->admin->is($payment->verifier));
    }

    public function test_a_charge_payment_cannot_be_verified_through_another_withdrawal(): void
    {
        $this->fund($this->customer, 500000);

        $fee = $this->charge();

        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload(['charge_payment_ids' => [$this->pay($fee)]]))
            ->assertCreated();

        $mine = WithdrawalRequest::latest('id')->first();
        $payment = $mine->chargePayments()->sole();

        // A second payout, with no charges of its own, must not be a way in.
        // Built directly: going through the API would be refused for the very
        // charge this test needs to leave unpaid.
        $other = new WithdrawalRequest([
            'amount_paise' => 10000,
            'name' => 'Asha Rao',
            'email' => 'asha@example.com',
            'mobile_number' => '9876543210',
            'upi_id' => 'asha@okhdfc',
        ]);
        $other->user()->associate($this->customer);
        $other->save();

        $this->actingAs($this->admin)
            ->post(route('withdrawals.charges.verify', [$other, $payment]), ['decision' => 'verify'])
            ->assertNotFound();

        $this->assertSame(ChargePaymentStatus::Pending, $payment->refresh()->status);
    }

    public function test_an_admin_can_publish_a_charge_with_its_own_qr(): void
    {
        $this->actingAs($this->admin)
            ->post(route('withdrawal-charges.store'), [
                'title' => 'GST',
                'description' => 'Goods and services tax',
                'type' => 'percent',
                'percent' => '18',
                'upi_id' => 'gst@okhdfc',
                'image' => UploadedFile::fake()->image('gst-qr.png'),
                'sort_order' => 0,
                'is_active' => '1',
                'audience' => 'all',
            ])
            ->assertRedirect(route('withdrawal-charges.index'));

        $charge = WithdrawalCharge::sole();

        $this->assertSame('GST', $charge->title);
        $this->assertSame('18% of the withdrawal', $charge->rule());
        $this->assertTrue($charge->is_active);

        Storage::disk(Uploads::disk())->assertExists($charge->qr_path);
    }

    public function test_a_fixed_charge_must_carry_an_amount(): void
    {
        $this->actingAs($this->admin)
            ->post(route('withdrawal-charges.store'), [
                'title' => 'Platform fee',
                'type' => 'fixed',
                'image' => UploadedFile::fake()->image('qr.png'),
                'audience' => 'all',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertSame(0, WithdrawalCharge::count());
    }

    public function test_a_charge_cannot_be_published_without_a_qr(): void
    {
        $this->actingAs($this->admin)
            ->post(route('withdrawal-charges.store'), [
                'title' => 'Platform fee',
                'type' => 'fixed',
                'amount' => '99',
                'audience' => 'all',
            ])
            ->assertSessionHasErrors('image');

        $this->assertSame(0, WithdrawalCharge::count());
    }

    public function test_the_admin_charge_screens_render(): void
    {
        $percent = $this->charge(['title' => 'GST', 'type' => 'percent', 'percent' => 18, 'amount_paise' => null, 'sort_order' => 0]);
        $fixed = $this->charge(['title' => 'Platform fee', 'sort_order' => 1]);

        // The index previews the sequence against a sample amount, so both
        // shapes of charge have to survive being worked out.
        $this->actingAs($this->admin)
            ->get(route('withdrawal-charges.index', ['sample' => '1500']))
            ->assertOk()
            ->assertSee('GST')
            ->assertSee('Platform fee')
            ->assertSee('18% of the withdrawal')
            // ₹270 GST + ₹99 fee.
            ->assertSee('₹369.00');

        $this->actingAs($this->admin)->get(route('withdrawal-charges.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('withdrawal-charges.edit', $percent))->assertOk();
        $this->actingAs($this->admin)->get(route('withdrawal-charges.edit', $fixed))->assertOk();
    }

    public function test_the_payout_screen_lists_the_charges_that_were_paid(): void
    {
        $this->fund($this->customer, 500000);

        $fee = $this->charge(['title' => 'Platform fee']);

        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload(['charge_payment_ids' => [$this->pay($fee)]]))
            ->assertCreated();

        $withdrawal = WithdrawalRequest::latest('id')->first();

        $this->actingAs($this->admin)
            ->get(route('withdrawals.show', $withdrawal))
            ->assertOk()
            ->assertSee('Charges paid')
            ->assertSee('Platform fee')
            ->assertSee('₹99.00')
            ->assertSee('UTR'.$fee->getKey().'0099');
    }

    /**
     * A charge collected only from the given customers.
     *
     * @param  list<User>  $customers
     * @param  array<string, mixed>  $attributes
     */
    protected function chargeFor(array $customers, array $attributes = []): WithdrawalCharge
    {
        $charge = $this->charge(array_merge(['applies_to_all' => false], $attributes));

        $charge->customers()->sync(array_map(fn (User $user) => $user->getKey(), $customers));

        return $charge;
    }

    public function test_each_customer_sees_the_shared_charges_plus_their_own(): void
    {
        $other = User::factory()->member()->create();

        $this->charge(['title' => 'GST', 'sort_order' => 0]);
        $this->chargeFor([$this->customer], ['title' => 'Account review fee', 'amount_paise' => 50000, 'sort_order' => 1]);
        $this->chargeFor([$other], ['title' => 'Other fee', 'sort_order' => 2]);

        $this->asCustomer()
            ->getJson('/api/withdrawals/charges?amount=1500')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'GST')
            ->assertJsonPath('data.1.title', 'Account review fee')
            ->assertJsonPath('data.1.step', 2)
            ->assertJsonPath('meta.step_count', 2)
            ->assertJsonPath('meta.total_paise', 59900);

        $this->asCustomer($other)
            ->getJson('/api/withdrawals/charges?amount=1500')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'GST')
            ->assertJsonPath('data.1.title', 'Other fee');
    }

    public function test_a_customer_with_no_charges_of_their_own_only_sees_the_shared_ones(): void
    {
        $other = User::factory()->member()->create();

        $this->chargeFor([$other], ['title' => 'Other fee']);

        $this->fund($this->customer, 500000);

        $this->asCustomer()
            ->getJson('/api/withdrawals/charges?amount=1500')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Nothing is owed, so the payout goes straight through.
        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload())
            ->assertCreated();
    }

    public function test_a_payout_is_refused_until_the_customers_own_charge_is_paid(): void
    {
        $this->fund($this->customer, 500000);

        $gst = $this->charge(['title' => 'GST', 'sort_order' => 0]);
        $mine = $this->chargeFor([$this->customer], ['title' => 'Account review fee', 'sort_order' => 1]);

        $paidGst = $this->pay($gst);

        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload(['charge_payment_ids' => [$paidGst]]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('charge_payment_ids');

        $this->asCustomer()
            ->postJson('/api/withdrawals', $this->payload(['charge_payment_ids' => [$paidGst, $this->pay($mine)]]))
            ->assertCreated()
            ->assertJsonCount(2, 'data.charges');
    }

    public function test_a_customer_cannot_pay_a_charge_meant_for_someone_else(): void
    {
        $other = User::factory()->member()->create();

        $theirs = $this->chargeFor([$other]);

        $this->asCustomer()
            ->postJson("/api/withdrawals/charges/{$theirs->id}/pay", [
                'amount' => '1500',
                'reference' => 'UTR123456',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'That charge does not apply to your account. Start the withdrawal again.');

        $this->assertSame(0, WithdrawalChargePayment::count());
    }

    public function test_an_admin_can_publish_a_charge_for_selected_customers(): void
    {
        $other = User::factory()->member()->create();

        $this->actingAs($this->admin)
            ->post(route('withdrawal-charges.store'), [
                'title' => 'Account review fee',
                'type' => 'fixed',
                'amount' => '500',
                'image' => UploadedFile::fake()->image('qr.png'),
                'is_active' => '1',
                'audience' => 'selected',
                'customer_ids' => [$this->customer->id, $other->id],
            ])
            ->assertRedirect(route('withdrawal-charges.index'));

        $charge = WithdrawalCharge::sole();

        $this->assertFalse($charge->applies_to_all);
        $this->assertEqualsCanonicalizing(
            [$this->customer->id, $other->id],
            $charge->customers()->pluck('users.id')->all()
        );

        // Narrowed to one customer, then opened up to everyone again: the
        // list is cleared rather than left behind.
        $this->actingAs($this->admin)
            ->put(route('withdrawal-charges.update', $charge), [
                'title' => 'Account review fee',
                'type' => 'fixed',
                'amount' => '500',
                'is_active' => '1',
                'audience' => 'selected',
                'customer_ids' => [$other->id],
            ])
            ->assertRedirect(route('withdrawal-charges.index'));

        $this->assertSame([$other->id], $charge->customers()->pluck('users.id')->all());

        $this->actingAs($this->admin)
            ->put(route('withdrawal-charges.update', $charge), [
                'title' => 'Account review fee',
                'type' => 'fixed',
                'amount' => '500',
                'is_active' => '1',
                'audience' => 'all',
                'customer_ids' => [$other->id],
            ])
            ->assertRedirect(route('withdrawal-charges.index'));

        $this->assertTrue($charge->refresh()->applies_to_all);
        $this->assertSame(0, $charge->customers()->count());
    }

    public function test_selected_customers_must_be_picked_and_must_be_customers(): void
    {
        $base = [
            'title' => 'Account review fee',
            'type' => 'fixed',
            'amount' => '500',
            'image' => UploadedFile::fake()->image('qr.png'),
            'audience' => 'selected',
        ];

        $this->actingAs($this->admin)
            ->post(route('withdrawal-charges.store'), $base)
            ->assertSessionHasErrors('customer_ids');

        // A staff account never withdraws through the app.
        $this->actingAs($this->admin)
            ->post(route('withdrawal-charges.store'), $base + ['customer_ids' => [$this->admin->id]])
            ->assertSessionHasErrors('customer_ids.0');

        $this->assertSame(0, WithdrawalCharge::count());
    }

    public function test_the_admin_screens_show_who_a_charge_is_for(): void
    {
        $charge = $this->chargeFor([$this->customer], ['title' => 'Account review fee']);

        $this->actingAs($this->admin)
            ->get(route('withdrawal-charges.index'))
            ->assertOk()
            ->assertSee('Selected customers only')
            ->assertSee('1 customer')
            ->assertSee($this->customer->name);

        $this->actingAs($this->admin)
            ->get(route('withdrawal-charges.edit', $charge))
            ->assertOk()
            ->assertSee('Who pays this charge')
            ->assertSee($this->customer->email);
    }

    public function test_deleting_a_customer_drops_them_from_the_charge(): void
    {
        $charge = $this->chargeFor([$this->customer]);

        $this->customer->delete();

        $this->assertSame(0, $charge->customers()->count());
        $this->assertModelExists($charge);
    }

    public function test_a_customer_cannot_reach_the_admin_charge_screens(): void
    {
        $this->actingAs($this->customer)
            ->get(route('withdrawal-charges.index'))
            ->assertForbidden();
    }
}
