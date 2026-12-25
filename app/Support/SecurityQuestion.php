<?php

namespace App\Support;

use Illuminate\Support\Facades\Hash;

/**
 * Curated security questions and answer hashing/matching helpers.
 *
 * Answers are normalized (trimmed, collapsed whitespace, lowercased) before
 * hashing so users are not tripped up by capitalization or accidental spaces.
 * Plain-text answers are never stored or returned.
 */
class SecurityQuestion
{
    /**
     * @var list<string>
     */
    public const LIST = [
        'What was the name of your first school?',
        'What is the name of the city where you were born?',
        'What was the name of your first pet?',
        "What is your mother's maiden name?",
        'What was the make or model of your first vehicle?',
        'What is your favorite childhood book or movie?',
        'What is the name of the street you grew up on?',
        'What is your favorite teacher\'s last name?',
    ];

    /**
     * Normalize an answer before hashing or verifying.
     */
    public static function normalizeAnswer(string $answer): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($answer));

        return mb_strtolower($collapsed ?? '');
    }

    /**
     * Hash a normalized security answer for storage.
     */
    public static function hashAnswer(string $answer): string
    {
        return Hash::make(self::normalizeAnswer($answer));
    }

    /**
     * Verify a plain-text answer against a stored hash.
     */
    public static function matches(string $answer, ?string $hash): bool
    {
        if (! is_string($hash) || $hash === '') {
            return false;
        }

        $normalized = self::normalizeAnswer($answer);
        if ($normalized === '') {
            return false;
        }

        return Hash::check($normalized, $hash);
    }
}
