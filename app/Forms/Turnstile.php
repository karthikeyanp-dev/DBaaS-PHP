<?php

namespace App\Forms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Asks Cloudflare Turnstile whether the browser passed its check (docs/site-behaviour.md, "Turnstile"). Anything but a
 * clear yes counts as no, within 5 seconds: it fails closed. The visitor's address is not sent along. The keys are read
 * while the site runs (config/site.php), so one release serves staging and the live site.
 *
 * Without a secret key there is nothing to ask: then forms work everywhere but on the live site, where every one is
 * refused and the log says why.
 */
final class Turnstile
{
    public const string VERIFY = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /** The key the page needs, or null when Turnstile is not set up. */
    public static function siteKey(): ?string
    {
        $key = trim((string) config('site.turnstile.site_key'));

        return $key !== '' && self::secret() !== '' ? $key : null;
    }

    public static function passes(string $token): bool
    {
        $secret = self::secret();
        if ($secret === '') {
            if (self::isLive()) {
                Log::error('TURNSTILE_SECRET_KEY is missing, so every form is refused.');
            }

            return ! self::isLive();
        }
        if (self::siteKey() === null) {
            Log::error('TURNSTILE_SITE_KEY is missing, so pages cannot ask for the check and every form is refused.');

            return false;
        }
        if ($token === '' || strlen($token) > 2048) {
            return false;
        }

        try {
            $answer = Http::asForm()->connectTimeout(5)->timeout(5)
                ->post(self::VERIFY, ['secret' => $secret, 'response' => $token]);
            $codes = $answer->json('error-codes');
            $codes = is_array($codes) ? array_filter($codes, 'is_string') : [];
            // A wrong key is our mistake, not the visitor's.
            $ours = array_filter($codes, fn (string $code): bool => str_ends_with($code, '-secret'));
            if ($ours !== []) {
                Log::error('Turnstile refuses our secret key: '.implode(', ', $ours));
            }

            return $answer->successful() && $answer->json('success') === true;
        } catch (Throwable $failed) {
            Log::error('Turnstile did not answer: '.class_basename($failed));

            return false;
        }
    }

    private static function secret(): string
    {
        return trim((string) config('site.turnstile.secret_key'));
    }

    private static function isLive(): bool
    {
        return config('site.env') === 'production';
    }
}
