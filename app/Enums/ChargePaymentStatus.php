<?php

namespace App\Enums;

/**
 * Where a customer's payment of one withdrawal charge stands.
 *
 * The customer pays each charge into its own QR and tells us the reference;
 * nothing is taken as true until an admin has matched it to the statement.
 */
enum ChargePaymentStatus: string
{
    case Pending = 'pending';

    case Verified = 'verified';

    case Rejected = 'rejected';

    /**
     * Human label for tables and API payloads.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting verification',
            self::Verified => 'Verified',
            self::Rejected => 'Rejected',
        };
    }

    /**
     * Tailwind classes used to render this status as a badge.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            self::Verified => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Rejected => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }
}
