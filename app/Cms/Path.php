<?php

namespace App\Cms;

/** Joins the parts of a problem's path: "", "cards" and "01JF…" make "cards.01JF…". */
final class Path
{
    public static function join(string $path, string $part): string
    {
        return $path === '' ? $part : "{$path}.{$part}";
    }
}
