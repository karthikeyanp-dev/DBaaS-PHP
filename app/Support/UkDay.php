<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * The day in the United Kingdom, for what ends at the end of a day there: a vacancy is open until the end of its
 * closing date, UK time (docs/decisions.md, "Lists, files and settings"). From the app's clock, so tests can move it.
 */
final class UkDay
{
    public const string ZONE = 'Europe/London';

    /** Today in the United Kingdom, such as 2026-12-20. */
    public static function today(): string
    {
        return Carbon::now(self::ZONE)->toDateString();
    }

    /** A date as visitors read it, such as "15 September 2025". */
    public static function spoken(string $date): string
    {
        return Carbon::createFromFormat('!Y-m-d', $date, self::ZONE)?->format('j F Y') ?? $date;
    }
}
