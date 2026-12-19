<?php

namespace App\Cms;

use InvalidArgumentException;
use RuntimeException;

/**
 * Every kind of section: one file per kind in app/Cms/Sections/, named after its type (CardsGrid.php is cardsGrid),
 * that returns Section::define(…).
 */
final class Sections
{
    /** @var array<string, Section>|null */
    private static ?array $all = null;

    /** @return array<string, Section> by type */
    public static function all(): array
    {
        if (self::$all !== null) {
            return self::$all;
        }

        $all = [];
        foreach (glob(__DIR__.'/Sections/*.php') ?: [] as $file) {
            $section = require $file;

            if (! $section instanceof Section || ucfirst($section->type) !== basename($file, '.php')) {
                throw new RuntimeException(basename($file).' must return Section::define(\''.lcfirst(basename($file, '.php')).'\', …).');
            }

            $all[$section->type] = $section;
        }
        ksort($all);

        return self::$all = $all;
    }

    public static function get(string $type): Section
    {
        return self::all()[$type] ?? throw new InvalidArgumentException("There is no section of the kind '{$type}'.");
    }

    public static function has(string $type): bool
    {
        return isset(self::all()[$type]);
    }
}
