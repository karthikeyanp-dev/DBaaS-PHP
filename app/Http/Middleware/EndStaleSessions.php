<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs people out (BUILD-PLAN.md, "Security"):
 * - after 12 hours without use, and 7 days after signing in at the latest;
 * - at once when they are switched off: the guard reads the person again at every request.
 *
 * It runs before Filament's sign-in check on every admin page, and on every admin address outside Filament.
 */
class EndStaleSessions
{
    public const IDLE_SECONDS = 12 * 60 * 60;

    public const MAX_SECONDS = 7 * 24 * 60 * 60;

    private const STARTED = 'cms.signed_in_at';

    private const SEEN = 'cms.last_seen_at';

    /**
     * Called when somebody signs in.
     */
    public static function start(Session $session): void
    {
        $now = now()->getTimestamp();

        $session->put(self::STARTED, $now);
        $session->put(self::SEEN, $now);
    }

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        $session = $request->session();
        $now = now()->getTimestamp();
        $started = $session->get(self::STARTED);
        $seen = $session->get(self::SEEN);

        if (! is_int($started) || ! is_int($seen)) {
            // A session from before these limits: it starts counting now.
            self::start($session);
            $started = $seen = $now;
        }

        if ($user->isSwitchedOff() || $now - $seen > self::IDLE_SECONDS || $now - $started > self::MAX_SECONDS) {
            $guard->logout();
            $session->invalidate();
            $session->regenerateToken();

            if ($request->expectsJson() && ! $request->hasHeader('X-Livewire')) {
                return response()->json(['message' => 'You have been signed out. Sign in again.'], 401);
            }

            return redirect()->guest(Filament::getDefaultPanel()->getLoginUrl() ?? '/admin/login');
        }

        $session->put(self::SEEN, $now);

        return $next($request);
    }
}
