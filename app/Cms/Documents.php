<?php

namespace App\Cms;

use InvalidArgumentException;
use RuntimeException;

/**
 * Every kind of document: one file per kind in app/Cms/Documents/, named after its kind (Page.php is page), that
 * returns DocumentType::define(…).
 */
final class Documents
{
    /** @var array<string, DocumentType>|null */
    private static ?array $all = null;

    /** @return array<string, DocumentType> by kind */
    public static function all(): array
    {
        if (self::$all !== null) {
            return self::$all;
        }

        $all = [];
        foreach (glob(__DIR__.'/Documents/*.php') ?: [] as $file) {
            $type = require $file;

            if (! $type instanceof DocumentType || ucfirst($type->kind) !== basename($file, '.php')) {
                throw new RuntimeException(basename($file).' must return DocumentType::define(\''.lcfirst(basename($file, '.php')).'\', …).');
            }

            $all[$type->kind] = $type;
        }
        ksort($all);

        return self::$all = $all;
    }

    public static function get(string $kind): DocumentType
    {
        return self::all()[$kind] ?? throw new InvalidArgumentException("There is no document of the kind '{$kind}'.");
    }

    public static function has(string $kind): bool
    {
        return isset(self::all()[$kind]);
    }
}
