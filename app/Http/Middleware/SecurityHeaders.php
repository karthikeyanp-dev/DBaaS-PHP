<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The security headers of every answer (docs/site-behaviour.md, "Response headers"). A header the answer already has
 * is kept: a download sets a stricter content policy of its own. Cached pages skip PHP, so the page cache's own rules
 * send the same headers (App\Cms\PageCache::rules()).
 *
 * Outside production every answer also tells search engines to keep nothing; in production browsers are told to use
 * HTTPS only, for a year, without subdomains.
 */
final class SecurityHeaders
{
    /** @var array<string, string> */
    private const array ALWAYS = [
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
        'Content-Security-Policy' => "base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'",
    ];

    /** @return array<string, string> */
    public static function all(): array
    {
        return config('site.env') === 'production'
            ? [...self::ALWAYS, 'Strict-Transport-Security' => 'max-age=31536000']
            : [...self::ALWAYS, 'X-Robots-Tag' => 'noindex, nofollow'];
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response instanceof Response) {
            foreach (self::all() as $name => $value) {
                if (! $response->headers->has($name)) {
                    $response->headers->set($name, $value);
                }
            }
        }

        return $response;
    }
}
