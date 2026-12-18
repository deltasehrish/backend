<?php

namespace App\Enums;

/**
 * Why a wallet row moved. Every entry in the ledger carries one of these, so
 * a balance can always be explained without reading application code.
 */
enum TransactionType: string
{
    /** An admin verified a UPI payment and credited the wallet. */
    case Deposit = 'deposit';

    /** Funds committed to an AI trading run and no longer spendable. */
    case TradeLock = 'trade_lock';

    /** A trading run finished: the lock lifts and the profit lands. */
    case TradePayout = 'trade_payout';

    /** A trading run was declined before it started; the lock lifts untouched. */
    case TradeRelease = 'trade_release';

    /** A payout was requested; the amount is held until it settles. */
    case WithdrawalLock = 'withdrawal_lock';

    /** The payout left the building: balance and lock both come down. */
    case WithdrawalPaid = 'withdrawal_paid';

    /** A payout was declined; the hold is returned to spendable balance. */
    case WithdrawalRelease = 'withdrawal_release';

    /** A manual correction made by an administrator. */
    case Adjustment = 'adjustment';

    /**
     * Human label for the ledger view and API payloads.
     */
    public function label(): string
    {
        return match ($this) {
            self::Deposit => 'Deposit approved',
            self::TradeLock => 'Funds committed to trading',
            self::TradePayout => 'Trading settled',
            self::TradeRelease => 'Trading request cancelled',
            self::WithdrawalLock => 'Withdrawal on hold',
            self::WithdrawalPaid => 'Withdrawal paid',
            self::WithdrawalRelease => 'Withdrawal returned',
            self::Adjustment => 'Manual adjustment',
        };
    }
}
