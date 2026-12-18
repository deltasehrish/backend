<?php

namespace App\Enums;

/**
 * How a withdrawal charge works out what it costs.
 *
 * Both shapes exist because both are asked for in practice: a platform fee is
 * usually a flat rupee figure, while GST is a slice of what is being withdrawn.
 */
enum ChargeType: string
{
    case Fixed = 'fixed';

    case Percent = 'percent';

    /**
     * Human label for tables, forms and API payloads.
     */
    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Fixed amount',
            self::Percent => 'Percentage of the withdrawal',
        };
    }
}
