<?php

namespace App\Providers\Filament;

use App\Auth\AdminAppAuthentication;
use App\Filament\Auth\RequestReset;
use App\Filament\Auth\SetUpApp;
use App\Filament\Auth\SignIn;
use App\Filament\Widgets\FailedEmails;
use App\Http\Middleware\EndStaleSessions;
use App\Http\Middleware\RequireFinishedCode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * The admin screens at /admin: lists, enquiries, people and settings (BUILD-PLAN.md, "Admin screens"). The editor is not
 * a Filament page; it uses this panel's sign-in session.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(SignIn::class)
            ->passwordReset(RequestReset::class)
            // Filament decides when it registers its routes whether a code is required, before anybody has signed in.
            // So it is required for everybody here, and our middleware decides per person: admins need a code,
            // editors use the password only.
            ->multiFactorAuthentication(
                [AdminAppAuthentication::make()->codeWindow(2)],
                setUpRequiredAction: SetUpApp::class,
                isRequired: true,
            )
            ->multiFactorAuthenticationRequiredMiddlewareName(RequireFinishedCode::class)
            ->colors([
                'primary' => Color::Purple,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->widgets([FailedEmails::class])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            // Persistent, so Livewire's requests from these pages are checked the same way.
            ->authMiddleware([
                EndStaleSessions::class,
                Authenticate::class,
            ], isPersistent: true);
    }
}
