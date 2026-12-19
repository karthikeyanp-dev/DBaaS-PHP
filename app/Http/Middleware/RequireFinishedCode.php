<?php

namespace App\Http\Middleware;

use App\Auth\CodeStep;
use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * An admin gets nothing until this session has finished the authenticator code (BUILD-PLAN.md, "Security"). It runs on
 * every Filament page in place of Filament's own check, and on every admin address outside Filament: the editor, canvas,
 * operations, uploads, CSV and downloads. Editors use the password only.
 *
 * - An admin without an app is sent to set one up.
 * - An admin whose session has not entered a code for the app they have now is signed out.
 */
class RequireFinishedCode
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! ($user instanceof User && $user->isAdmin())) {
            return $next($request);
        }

        $panel = Filament::getDefaultPanel();

        if (! $user->hasApp()) {
            return $this->refuse($request, (string) $panel->getSetUpRequiredMultiFactorAuthenticationUrl());
        }

        if (! CodeStep::isFinished($request->session(), $user)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $this->refuse($request, $panel->getLoginUrl() ?? '/admin/login');
        }

        return $next($request);
    }

    private function refuse(Request $request, string $to): Response
    {
        // Our own JSON addresses (operations, uploads) get a refusal; pages and Livewire follow the redirect.
        if ($request->expectsJson() && ! $request->hasHeader('X-Livewire')) {
            return response()->json(['message' => 'Finish signing in with the code from your authenticator app.'], 403);
        }

        return redirect()->guest($to);
    }
}
