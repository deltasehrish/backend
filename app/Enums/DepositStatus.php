<?php

namespace App\Enums;

/**
 * Where a customer's "I have paid" submission sits in the review queue.
 */
enum DepositStatus: string
{
    case Pending = 'pending';

    case Approved = 'approved';

    case Rejected = 'rejected';

    /**
     * Human label for tables and API payloads.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting verification',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
        };
    }

    /**
     * Whether the customer should still see a buffering indicator for this row.
     */
    public function isPending(): bool
    {
        return $this === self::Pending;
    }

    /**
     * Tailwind classes used to render this status as a badge.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            self::Approved => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Rejected => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }
}
