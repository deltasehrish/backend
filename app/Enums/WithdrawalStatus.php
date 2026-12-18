<?php

namespace App\Enums;

/**
 * The lifecycle of a payout request. The money is locked from the moment the
 * customer submits the form until it is either paid out or the request is
 * declined, so the same rupees cannot be sent twice.
 */
enum WithdrawalStatus: string
{
    case Pending = 'pending';

    case Approved = 'approved';

    case Paid = 'paid';

    case Rejected = 'rejected';

    /**
     * Human label for tables and API payloads.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting approval',
            self::Approved => 'Approved, payout in progress',
            self::Paid => 'Paid',
            self::Rejected => 'Rejected',
        };
    }

    /**
     * Whether the request still holds the customer's funds.
     */
    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::Approved], true);
    }

    /**
     * Tailwind classes used to render this status as a badge.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            self::Approved => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::Paid => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Rejected => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }
}
