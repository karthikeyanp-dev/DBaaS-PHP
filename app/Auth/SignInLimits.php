<?php

namespace App\Auth;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Sign-in limits on top of Filament's (docs/decisions.md, "Sign-in and people"): in 15 minutes, 5 failed tries for one
 * address from one place, 20 for one address, 30 from one place. A wrong password and a wrong code both count.
 *
 * The keys hold keyed hashes, never the email address or the network address themselves, and they are gone from the
 * cache when the 15 minutes are over.
 */
final class SignInLimits
{
    public const MINUTES = 15;

    private const PAIR = 5;

    private const ADDRESS = 20;

    private const PLACE = 30;

    public function __construct(
        private readonly string $email,
        private readonly string $ip,
    ) {}

    /**
     * Seconds until another try is allowed; 0 when one is allowed now.
     */
    public function wait(): int
    {
        $wait = 0;

        foreach ($this->keys() as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $wait = max($wait, RateLimiter::availableIn($key));
            }
        }

        return $wait;
    }

    public function failed(): void
    {
        foreach (array_keys($this->keys()) as $key) {
            RateLimiter::hit($key, self::MINUTES * 60);
        }
    }

    public function succeeded(): void
    {
        RateLimiter::clear($this->pairKey());
    }

    /**
     * @return array<string, int> key => tries allowed
     */
    private function keys(): array
    {
        $address = self::hash(mb_strtolower(trim($this->email)));
        $place = self::hash($this->ip);

        return [
            $this->pairKey() => self::PAIR,
            "sign-in:address:{$address}" => self::ADDRESS,
            "sign-in:place:{$place}" => self::PLACE,
        ];
    }

    private function pairKey(): string
    {
        return 'sign-in:pair:'.self::hash(mb_strtolower(trim($this->email))).':'.self::hash($this->ip);
    }

    public static function hash(string $value): string
    {
        $key = config('app.key');

        return hash_hmac('sha256', $value, is_string($key) ? $key : '');
    }
}
