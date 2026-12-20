<?php

namespace App\Cms;

use InvalidArgumentException;
use RuntimeException;

/**
 * Every kind of list entry: the vacancies, certificates and logos that pages take their cards from (BUILD-PLAN.md,
 * "Database"). One file per kind in app/Cms/Entries/, named after its kind (Vacancy.php is vacancy), that returns
 * DocumentType::define(…, hasAddress: false). The definition names the fields, as for documents; an entry stores them in
 * columns of its own table (App\Models\Vacancy and the others), and its status and place in the list beside them.
 */
final class Entries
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
        foreach (glob(__DIR__.'/Entries/*.php') ?: [] as $file) {
            $type = require $file;

            if (! $type instanceof DocumentType || ucfirst($type->kind) !== basename($file, '.php') || $type->hasAddress) {
                throw new RuntimeException(basename($file).' must return DocumentType::define(\''.lcfirst(basename($file, '.php')).'\', …, hasAddress: false).');
            }

            $all[$type->kind] = $type;
        }
        ksort($all);

        return self::$all = $all;
    }

    public static function get(string $kind): DocumentType
    {
        return self::all()[$kind] ?? throw new InvalidArgumentException("There is no list entry of the kind '{$kind}'.");
    }
}
