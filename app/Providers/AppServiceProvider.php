<?php

namespace App\Providers;

use App\Auth\SignOutEverywhere;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Resetting the password signs out everywhere (docs/decisions.md, "Sign-in and people").
        Event::listen(PasswordReset::class, function (PasswordReset $event): void {
            if ($event->user instanceof User) {
                SignOutEverywhere::person($event->user);
            }
        });
    }
}
