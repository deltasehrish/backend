<?php

namespace App\Enums;

/**
 * The lifecycle of an AI trading run. Funds stay locked for as long as the
 * status is "open", so the customer cannot withdraw money that is in play.
 */
enum TradingStatus: string
{
    case Pending = 'pending';

    case Running = 'running';

    case Completed = 'completed';

    case Rejected = 'rejected';

    /**
     * Human label for tables and API payloads.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for the desk',
            self::Running => 'Trading in progress',
            self::Completed => 'Completed',
            self::Rejected => 'Declined',
        };
    }

    /**
     * Whether the run still holds the customer's funds. Exactly one open run is
     * allowed per customer at a time.
     */
    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::Running], true);
    }

    /**
     * Tailwind classes used to render this status as a badge.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            self::Running => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::Completed => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Rejected => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }
}
