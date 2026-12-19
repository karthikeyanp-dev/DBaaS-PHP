<?php

namespace App\Filament\Auth;

use App\Auth\CodeStep;
use App\Models\User;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Filament\Schemas\Schema;

/**
 * Filament's sign-in page with our rules on top (BUILD-PLAN.md, "Security"): no "Remember me", because a session must
 * end after 12 hours without use and after 7 days at the latest; and a session that entered the authenticator code is
 * marked as having finished the code step.
 */
class SignIn extends Login
{
    public function authenticate(): ?LoginResponse
    {
        // Filament asks for the code only after the password is right, in a second submission of the same form.
        $withCode = $this->isSubmittingMultiFactorChallenge();

        $response = parent::authenticate();

        $user = Filament::auth()->user();

        if ($response !== null && $withCode && $user instanceof User) {
            CodeStep::passed(session()->driver(), $user);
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
}
