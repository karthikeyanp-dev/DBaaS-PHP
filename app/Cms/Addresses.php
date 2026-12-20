<?php

namespace App\Cms;

/**
 * Page addresses (BUILD-PLAN.md, architecture 4; docs/decisions.md, "Pages, addresses and SEO"). An address is one part
 * after the slash, kept in its exact case. The reserved names belong to the website itself, so no page can take them.
 */
final class Addresses
{
    /** The names of the website's own addresses, and "home", which is the home page's own name for "/". */
    public const array RESERVED = [
        'home', 'admin', 'livewire', 'filament', 'build', 'media', 'page-cache', 'storage', 'css', 'js', 'fonts', 'search',
        'page-not-found', 'up', 'host-check',
    ];

    /** A regular expression for a route: one address part that is not reserved. */
    public static function pattern(): string
    {
        return '(?!(?:'.implode('|', array_map(fn (string $name): string => preg_quote($name, '/'), self::RESERVED)).')$)'
            .'[A-Za-z0-9][A-Za-z0-9-]{0,199}';
    }

    public static function isReserved(string $slug): bool
    {
        return in_array(strtolower($slug), self::RESERVED, true);
    }
}
