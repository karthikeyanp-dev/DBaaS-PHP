<?php

namespace App\Auth;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\Actions\SetUpAppAuthenticationAction;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Facades\Filament;
use SensitiveParameter;

/**
 * Filament's authenticator app (TOTP with a QR code), without recovery codes. Setting the app up proves it with a code,
 * so the session that does it has finished the code step.
 */
class AdminAppAuthentication extends AppAuthentication
{
    /**
     * Only "Set up". An admin cannot turn their own app off; for a lost phone another admin chooses
     * "New authenticator app" (Phase 6), or `person:reset-app` is run once by cron (docs/decisions.md).
     *
     * @return array<Action>
     */
    public function getActions(): array
    {
        $user = Filament::auth()->user();

        return [
            SetUpAppAuthenticationAction::make($this)
                ->hidden(fn (): bool => $user === null || $this->isEnabled($user)),
        ];
    }

    public function saveSecret(HasAppAuthentication $user, #[SensitiveParameter] ?string $secret): void
    {
        parent::saveSecret($user, $secret);

        $signedIn = Filament::auth()->user();

        // Only the person's own session, never another admin's who clears somebody else's app.
        if ($secret !== null && $user instanceof User && $signedIn instanceof User && $signedIn->is($user)) {
            CodeStep::passed(session()->driver(), $user);
        }
    }
}
