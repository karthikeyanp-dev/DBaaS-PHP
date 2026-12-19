<?php

namespace App\Filament\Auth;

use App\Auth\CodeStep;
use App\Auth\SignInLimits;
use App\Http\Middleware\EndStaleSessions;
use App\Models\User;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Filament's sign-in page with our rules on top (BUILD-PLAN.md, "Security"):
 * - the sign-in limits of SignInLimits, checked before the password;
 * - no "Remember me", because a session must end after 12 hours without use and after 7 days at the latest;
 * - a session that entered the authenticator code is marked as having finished the code step.
 */
class SignIn extends Login
{
    public function authenticate(): ?LoginResponse
    {
        $email = $this->data['email'] ?? '';
        $limits = new SignInLimits(is_string($email) ? $email : '', (string) request()->ip());

        if (($wait = $limits->wait()) > 0) {
            throw ValidationException::withMessages([
                'data.email' => 'Too many tries. Try again in '.self::minutes($wait).'.',
            ]);
        }

        // Filament asks for the code only after the password is right, in a second submission of the same form.
        $withCode = $this->isSubmittingMultiFactorChallenge();

        try {
            $response = parent::authenticate();
        } catch (ValidationException $exception) {
            $limits->failed();

            throw $exception;
        }

        $user = Filament::auth()->user();

        if ($response !== null && $user instanceof User) {
            $limits->succeeded();
            EndStaleSessions::start(session()->driver());

            if ($withCode) {
                CodeStep::passed(session()->driver(), $user);
            }
        }

        return $response;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
            ]);
    }

    private static function minutes(int $seconds): string
    {
        $minutes = max(1, (int) ceil($seconds / 60));

        return $minutes === 1 ? '1 minute' : "{$minutes} minutes";
    }
}
