<?php

namespace App\Services;

use App\Models\User;
use App\Models\WithdrawalCharge;
use App\Models\WithdrawalChargePayment;
use App\Models\WithdrawalRequest;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Works the published charges out against an amount, and records what a
 * customer has paid towards them.
 *
 * The popups the app shows are exactly the active charges in order, so this is
 * the one place that decides what a withdrawal costs — both the quote the
 * customer is shown and the check made when they finally submit.
 */
class WithdrawalChargeService
{
    /**
     * The charges the given customer is walked through, in popup order. Null
     * gives only the charges every customer pays.
     *
     * @return Collection<int, WithdrawalCharge>
     */
    public function sequence(?User $user): Collection
    {
        return WithdrawalCharge::sequence($user);
    }

    /**
     * Resolve every charge against a withdrawal amount.
     *
     * Returns one entry per popup — the step number the app renders, what it
     * costs, and the QR to scan — plus the total, which is what gets recorded
     * on the payout request.
     *
     * @return array{steps: list<array<string, mixed>>, total_paise: int, step_count: int}
     */
    public function quote(int $withdrawalPaise, ?User $user): array
    {
        $charges = $this->sequence($user);

        $steps = $charges->values()->map(function (WithdrawalCharge $charge, int $index) use ($withdrawalPaise, $charges) {
            $paise = $charge->chargeFor($withdrawalPaise);

            return [
                'charge_id' => $charge->getKey(),
                // 1-based so the app can render "Step 1 of 3" without doing
                // arithmetic on an index.
                'step' => $index + 1,
                'step_count' => $charges->count(),

                'title' => $charge->title,
                'description' => $charge->description,
                'instructions' => $charge->instructions,

                'type' => $charge->type->value,
                'rule' => $charge->rule(),
                'percent' => $charge->type->value === 'percent' ? (float) $charge->percent : null,

                'amount_paise' => $paise,
                'amount' => Money::format($paise),

                'upi_id' => $charge->upi_id,
                'qr_image_url' => $charge->qrUrl(),
            ];
        })->all();

        $total = array_sum(array_column($steps, 'amount_paise'));

        return [
            'steps' => $steps,
            'step_count' => count($steps),
            'total_paise' => $total,
        ];
    }

    /**
     * Record that a customer says they have paid one charge.
     *
     * The charge is copied onto the row rather than referenced, so an admin
     * editing the catalogue later cannot change what this customer was asked
     * for. It lands unattached — the withdrawal it belongs to does not exist
     * until the last popup is closed.
     *
     * @param  array<string, mixed>  $claim  What the customer filled in on the
     *                                       form: reference, payer details and
     *                                       the stored screenshot path.
     */
    public function recordPayment(
        WithdrawalCharge $charge,
        User $user,
        int $withdrawalPaise,
        array $claim,
    ): WithdrawalChargePayment {
        $payment = new WithdrawalChargePayment($claim);

        $payment->forceFill([
            'title' => $charge->title,
            'rule' => $charge->rule(),
            'amount_paise' => $charge->chargeFor($withdrawalPaise),
            'upi_id' => $charge->upi_id,
            'qr_path' => $charge->qr_path,
            'withdrawal_amount_paise' => $withdrawalPaise,
            'sort_order' => $charge->sort_order,
        ]);

        $payment->user()->associate($user);
        $payment->charge()->associate($charge);
        $payment->save();

        return $payment;
    }

    /**
     * The payments a customer has made but not yet tied to a payout — what
     * they have paid during the walk they are part-way through.
     *
     * @return Collection<int, WithdrawalChargePayment>
     */
    public function unattachedFor(User $user): Collection
    {
        return WithdrawalChargePayment::query()
            ->where('user_id', $user->getKey())
            ->unattached()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Tie the given payments to a payout request, under the lock the caller is
     * already holding.
     *
     * Scoped to the customer's own unattached rows, so an id belonging to
     * somebody else — or one already spent on an earlier withdrawal — cannot
     * be claimed a second time. Returns the total actually attached.
     *
     * @param  list<int>  $paymentIds
     */
    public function attach(array $paymentIds, WithdrawalRequest $withdrawal): int
    {
        if ($paymentIds === []) {
            return 0;
        }

        return DB::transaction(function () use ($paymentIds, $withdrawal) {
            $payments = WithdrawalChargePayment::query()
                ->whereIn('id', $paymentIds)
                ->where('user_id', $withdrawal->user_id)
                ->unattached()
                ->lockForUpdate()
                ->get();

            WithdrawalChargePayment::whereIn('id', $payments->modelKeys())
                ->update(['withdrawal_request_id' => $withdrawal->getKey()]);

            return (int) $payments->sum('amount_paise');
        });
    }
}
