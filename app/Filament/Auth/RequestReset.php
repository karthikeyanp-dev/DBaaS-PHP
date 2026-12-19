<?php

namespace App\Filament\Auth;

use App\Auth\SignInLimits;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;

/**
 * "Forgot password?" with our rules on top (docs/decisions.md, "Sign-in and people"):
 * - 3 reset emails an hour for one address, counted whether or not anybody has that address;
 * - the same answer for an address nobody has, so the page never tells who has an account.
 *
 * The link works once, for 60 minutes (config/auth.php).
 */
class RequestReset extends RequestPasswordReset
{
    public const PER_HOUR = 3;

    public function request(): void
    {
        $email = $this->data['email'] ?? '';
        $key = 'password-reset:'.SignInLimits::hash(mb_strtolower(trim(is_string($email) ? $email : '')));

        if (RateLimiter::tooManyAttempts($key, self::PER_HOUR)) {
            Notification::make()
                ->title('Too many reset emails')
                ->body('Three emails an hour can be sent to one address. Try again in '.max(1, (int) ceil(RateLimiter::availableIn($key) / 60)).' minutes.')
                ->danger()
                ->send();

            return;
        }

        RateLimiter::hit($key, 60 * 60);

        parent::request();
    }

    protected function getFailureNotification(string $status): ?Notification
    {
        if ($status === Password::INVALID_USER) {
            return $this->getSentNotification(Password::RESET_LINK_SENT);
        }

        return parent::getFailureNotification($status);
    }
}
