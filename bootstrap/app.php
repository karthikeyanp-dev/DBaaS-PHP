<?php

use App\Http\Middleware\EndStaleSessions;
use App\Http\Middleware\RequireFinishedCode;
use App\Support\HostLayout;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('site')->group(base_path('routes/site.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Public pages run without Laravel's session, cookie and CSRF middleware (BUILD-PLAN.md, architecture 2):
        // the HTML PHP draws is then the same as the cached file, and nothing is stored in the browser before consent.
        $middleware->group('site', [
            SubstituteBindings::class,
        ]);

        // Admin addresses outside Filament (the editor, canvas, operations, uploads, CSV and downloads), on top of
        // 'web': the same checks as the admin pages, in the same order (BUILD-PLAN.md, "Security").
        $middleware->group('admin', [
            EndStaleSessions::class,
            Authenticate::class,
            AuthenticateSession::class,
            RequireFinishedCode::class,
        ]);

        // Laravel moves sign-in checks ahead of other middleware. Ours must run before Filament's, so that a
        // switched-off person is signed out instead of being shown a refusal while still signed in.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: EndStaleSessions::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

// On the host (and in Docker), storage, .env and the document root live outside the release.
return HostLayout::apply($app);
