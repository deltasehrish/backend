<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Exceptions\InsufficientFundsException;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only place wallet balances change.
 *
 * Every movement goes through apply(), which re-reads the wallet under a row
 * lock before doing arithmetic. That matters because all of these flows are
 * driven by an admin clicking a button: two admins reviewing the same queue,
 * or one admin double-clicking, would otherwise interleave a read of the old
 * balance with a write of the new one and lose money.
 */
class WalletService
{
    /**
     * The wallet for a user, created on first use.
     *
     * Users made before the wallet tables existed — and the seeded admin, which
     * is created with model events muted — have no wallet row until this runs.
     */
    public function for(User $user): Wallet
    {
        return Wallet::firstOrCreate(['user_id' => $user->getKey()]);
    }

    /**
     * Move money in or out of the spendable balance.
     */
    public function credit(Wallet $wallet, int $paise, TransactionType $type, ?Model $source = null, ?User $by = null, ?string $description = null, ?string $title = null): WalletTransaction
    {
        $this->assertPositive($paise);

        return $this->apply($wallet, $paise, 0, $type, $source, $by, $description, $title);
    }

    /**
     * Take money out of the wallet without touching a hold.
     */
    public function debit(Wallet $wallet, int $paise, TransactionType $type, ?Model $source = null, ?User $by = null, ?string $description = null, ?string $title = null): WalletTransaction
    {
        $this->assertPositive($paise);

        return $this->apply($wallet, -$paise, 0, $type, $source, $by, $description, $title);
    }

    /**
     * Reserve part of the balance. The money stays in the wallet but stops
     * being spendable, so it cannot be committed to two things at once.
     */
    public function hold(Wallet $wallet, int $paise, TransactionType $type, ?Model $source = null, ?User $by = null, ?string $description = null): WalletTransaction
    {
        $this->assertPositive($paise);

        return $this->apply($wallet, 0, $paise, $type, $source, $by, $description);
    }

    /**
     * Give a hold back to the spendable balance, e.g. a rejected withdrawal.
     */
    public function release(Wallet $wallet, int $paise, TransactionType $type, ?Model $source = null, ?User $by = null, ?string $description = null): WalletTransaction
    {
        $this->assertPositive($paise);

        return $this->apply($wallet, 0, -$paise, $type, $source, $by, $description);
    }

    /**
     * Pay held money out: the hold and the balance both come down together, so
     * the funds never become spendable in between.
     */
    public function settleHold(Wallet $wallet, int $paise, TransactionType $type, ?Model $source = null, ?User $by = null, ?string $description = null): WalletTransaction
    {
        $this->assertPositive($paise);

        return $this->apply($wallet, -$paise, -$paise, $type, $source, $by, $description);
    }

    /**
     * Close out a trading run: the stake stops being held and the profit (or
     * loss, if negative) is applied, in one movement.
     */
    public function settleTrade(Wallet $wallet, int $stakePaise, int $profitPaise, ?Model $source = null, ?User $by = null, ?string $description = null): WalletTransaction
    {
        $this->assertPositive($stakePaise);

        if ($profitPaise < -$stakePaise) {
            throw new InvalidArgumentException('A trading run cannot lose more than its stake.');
        }

        return $this->apply(
            $wallet, $profitPaise, -$stakePaise, TransactionType::TradePayout, $source, $by, $description
        );
    }

    /**
     * Apply signed deltas to the balance and the hold, and write the ledger row.
     *
     * Safe to call inside an outer transaction — Laravel nests it as a
     * savepoint, and the row lock is held until the outermost commit, which is
     * what lets a caller flip a request's status and move the money together.
     */
    public function apply(Wallet $wallet, int $balanceDelta, int $lockedDelta, TransactionType $type, ?Model $source = null, ?User $by = null, ?string $description = null, ?string $title = null): WalletTransaction
    {
        return DB::transaction(function () use ($wallet, $balanceDelta, $lockedDelta, $type, $source, $by, $description, $title) {
            /** @var Wallet $fresh */
            $fresh = Wallet::whereKey($wallet->getKey())->lockForUpdate()->firstOrFail();

            $balance = $fresh->balance_paise + $balanceDelta;
            $locked = $fresh->locked_paise + $lockedDelta;

            if ($balance < 0) {
                throw new InsufficientFundsException(sprintf(
                    'This would take the wallet below zero: the balance is %s.',
                    Money::format($fresh->balance_paise)
                ));
            }

            if ($locked < 0) {
                throw new InsufficientFundsException(
                    'This would release more than is currently on hold.'
                );
            }

            if ($locked > $balance) {
                throw new InsufficientFundsException(sprintf(
                    'Only %s is available to commit.',
                    Money::format(max($fresh->availablePaise(), 0))
                ));
            }

            $fresh->forceFill([
                'balance_paise' => $balance,
                'locked_paise' => $locked,
            ])->save();

            $transaction = new WalletTransaction([
                'type' => $type,
                'title' => $title,
                'amount_paise' => $balanceDelta,
                'locked_delta_paise' => $lockedDelta,
                'balance_after_paise' => $balance,
                'locked_after_paise' => $locked,
                'description' => $description,
                'performed_by' => $by?->getKey(),
            ]);

            $transaction->wallet()->associate($fresh);

            if ($source !== null) {
                $transaction->source()->associate($source);
            }

            $transaction->save();

            // The caller usually still holds the instance it passed in; keep it
            // usable rather than silently stale.
            $wallet->forceFill([
                'balance_paise' => $balance,
                'locked_paise' => $locked,
            ])->syncOriginal();

            return $transaction;
        });
    }

    /**
     * Amounts are signed at the call site by choosing credit/debit, so a
     * negative reaching one of them means a caller made a mistake.
     */
    protected function assertPositive(int $paise): void
    {
        if ($paise <= 0) {
            throw new InvalidArgumentException('The amount must be greater than zero.');
        }
    }
}
