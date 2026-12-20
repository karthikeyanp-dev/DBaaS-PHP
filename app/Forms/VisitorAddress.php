<?php

namespace App\Forms;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * The visitor's network address, for counting forms (docs/site-behaviour.md, "Visitor address and rate limit"). With
 * CLIENT_IP_HEADER set (cf-connecting-ip behind Cloudflare) the last entry of that header, which our own proxy wrote;
 * everything before it can be made up. Without it, the address the web server saw. An IPv6 address counts by its first
 * 64 bits, because one connection has all the rest. Without an address, all such visitors share one limit, and that is
 * logged once a day.
 *
 * The address is never stored or logged: the rate limit keeps a keyed hash of it (App\Forms\FormLimit).
 */
final class VisitorAddress
{
    public const string UNKNOWN = 'unknown';

    public static function of(Request $request): string
    {
        $header = trim((string) config('site.client_ip_header'));
        $raw = $header !== '' ? (string) $request->headers->get($header, '') : $request->server->getString('REMOTE_ADDR');
        $parts = explode(',', $raw);
        $address = self::bare(trim((string) end($parts)));

        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return $address;
        }
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            return self::firstHalf($address);
        }

        if (Cache::add('forms:address-unknown-warned', true, now()->addDay())) {
            Log::warning('The address of visitors cannot be read, so all of them share one limit for forms. Check CLIENT_IP_HEADER.');
        }

        return self::UNKNOWN;
    }

    /** Without brackets, a port, a zone, or the IPv4 prefix of IPv6. */
    private static function bare(string $address): string
    {
        $address = preg_replace('/^\[(.+)\](:\d+)?$/', '$1', $address) ?? '';
        $address = preg_replace('/^(\d+\.\d+\.\d+\.\d+):\d+$/', '$1', $address) ?? '';
        $address = preg_replace('/^::ffff:(?=\d+\.)/i', '', $address) ?? '';

        return explode('%', $address)[0];
    }

    private static function firstHalf(string $address): string
    {
        $packed = inet_pton($address);
        if ($packed === false) {
            return self::UNKNOWN;
        }
        $groups = array_values((array) unpack('n4', substr($packed, 0, 8)));

        return implode(':', array_map(fn (mixed $group): string => dechex((int) $group), $groups)).'::/64';
    }
}
