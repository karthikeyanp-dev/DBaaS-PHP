<?php

namespace App\Forms;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Five valid forms per visitor address in ten minutes (docs/site-behaviour.md, "Visitor address and rate limit"), counted
 * in the database cache, the only shared store a cPanel host has. Only forms that passed every check of their fields are
 * counted, so a visitor who corrects a mistake loses nothing. The key holds a keyed hash of the address, never the
 * address itself.
 */
final class FormLimit
{
    public const int MOST = 5;

    public const int SECONDS = 600;

    /** Counts this form and says whether it may be sent. */
    public static function allows(string $address): bool
    {
        $key = 'forms:'.hash_hmac('sha256', $address, (string) config('app.key'));
        if (RateLimiter::tooManyAttempts($key, self::MOST)) {
            return false;
        }
        RateLimiter::hit($key, self::SECONDS);

        return true;
    }
}
