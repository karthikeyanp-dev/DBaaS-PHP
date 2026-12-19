<?php

namespace App\Filament\Auth;

use App\Models\User;
use Filament\Auth\MultiFactor\Pages\SetUpRequiredMultiFactorAuthentication;
use Filament\Facades\Filament;

/**
 * Where an admin without an authenticator app is sent at sign-in. Editors use the password only, so they are sent on.
 */
class SetUpApp extends SetUpRequiredMultiFactorAuthentication
{
    public function mount(): void
    {
        $user = Filament::auth()->user();

        if (! ($user instanceof User && $user->isAdmin())) {
            $this->redirect(Filament::getUrl());

            return;
        }

        parent::mount();
    }
}
