<?php

declare(strict_types=1);

namespace ElePHPant\Cookie\Config;

/** Relative durations such as "2 hours" or "1 week 3 days". */
final class Duration
{
    private const PATTERN = '/^\+?(\s*\d+\s*(sec|second|min|minute|hour|day|week|fortnight|month|year)s?)+\s*$/iD';

    /** Returns the Unix timestamp this long after $now, or null when the text is not a positive duration. */
    public static function after(string $duration, int $now): ?int
    {
        if (preg_match(self::PATTERN, $duration) !== 1) {
            return null;
        }

        $timestamp = strtotime($duration, $now);

        return $timestamp !== false && $timestamp > $now ? $timestamp : null;
    }
}
