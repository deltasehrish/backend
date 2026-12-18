<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Every amount in the wallet system is stored as an integer number of paise.
 *
 * Rupees only ever exist at the edges — a form field on the way in, a formatted
 * string on the way out. Keeping the stored value an integer means adding a
 * deposit to a balance can never drift the way binary floats do.
 */
final class Money
{
    /**
     * Paise in one rupee.
     */
    public const SUBUNITS = 100;

    /**
     * The largest amount any single request may carry, as a guard against a
     * fat-fingered admin crediting an absurd sum: 100 crore rupees. In practice
     * the form rules bite first — they cap the rupee part at nine digits.
     */
    public const MAX_PAISE = 1_000_000_000 * self::SUBUNITS;

    /**
     * Convert a rupee amount from a form or API payload into paise.
     *
     * Works on the decimal string rather than casting to float, so an input of
     * "0.29" cannot land on 28 paise through a rounding error.
     */
    public static function toPaise(int|float|string $rupees): int
    {
        $value = trim((string) $rupees);

        if ($value === '') {
            throw new InvalidArgumentException('An empty value is not an amount.');
        }

        // Tolerate the separators people paste in from a banking app.
        $value = str_replace([',', ' ', '₹'], '', $value);

        if (! preg_match('/^(-)?(\d+)(?:\.(\d{1,2}))?$/', $value, $matches)) {
            throw new InvalidArgumentException("[{$rupees}] is not a valid rupee amount.");
        }

        $sign = $matches[1] === '-' ? -1 : 1;
        $whole = (int) $matches[2];
        // "1.5" means 50 paise, not 5 — pad on the right, not the left.
        $fraction = (int) str_pad($matches[3] ?? '', 2, '0', STR_PAD_RIGHT);

        return $sign * ($whole * self::SUBUNITS + $fraction);
    }

    /**
     * The plain decimal form, e.g. 123456 becomes "1234.56". Used to prefill
     * number inputs, where a grouped or prefixed string would be rejected.
     */
    public static function toRupees(int $paise): string
    {
        $sign = $paise < 0 ? '-' : '';
        $paise = abs($paise);

        return $sign.intdiv($paise, self::SUBUNITS).'.'.str_pad(
            (string) ($paise % self::SUBUNITS), 2, '0', STR_PAD_LEFT
        );
    }

    /**
     * The display form, e.g. "₹1,23,456.78" in the Indian grouping convention.
     */
    public static function format(int $paise, bool $symbol = true): string
    {
        $sign = $paise < 0 ? '-' : '';
        $paise = abs($paise);

        $whole = (string) intdiv($paise, self::SUBUNITS);
        $fraction = str_pad((string) ($paise % self::SUBUNITS), 2, '0', STR_PAD_LEFT);

        // Indian digit grouping: the last three digits, then pairs.
        if (strlen($whole) > 3) {
            $last = substr($whole, -3);
            $rest = substr($whole, 0, -3);
            $whole = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last;
        }

        return $sign.($symbol ? '₹' : '').$whole.'.'.$fraction;
    }
}
