<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Contracts\Session\Session;

/**
 * Remembers, in the session, that this session has proved the admin's authenticator app: with a code at sign-in, or
 * with a code while setting the app up. The mark is tied to the app's secret, so it no longer counts once the app is
 * cleared or set up again somewhere else, and a session that signed in with the password alone never gets it.
 */
final class CodeStep
{
    private const KEY = 'cms.code_step';

    public static function passed(Session $session, User $user): void
    {
        $secret = $user->getAppAuthenticationSecret();

        if ($secret === null || $secret === '') {
            return;
        }

        $session->put(self::KEY, self::fingerprint($user, $secret));
    }

    public static function isFinished(Session $session, User $user): bool
    {
        $secret = $user->getAppAuthenticationSecret();
        $mark = $session->get(self::KEY);

        if ($secret === null || $secret === '' || ! is_string($mark)) {
            return false;
        }

        return hash_equals(self::fingerprint($user, $secret), $mark);
    }

    private static function fingerprint(User $user, string $secret): string
    {
        $key = config('app.key');

        return hash_hmac('sha256', $user->getKey().'|'.$secret, is_string($key) ? $key : '');
    }
}
