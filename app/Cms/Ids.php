<?php

namespace App\Cms;

use Illuminate\Support\Str;

/**
 * The stable ids of documents, sections and list items: ULIDs in capitals, as Laravel makes them. Operations name
 * things by these ids, never by their position (BUILD-PLAN.md, architecture 3).
 */
final class Ids
{
    public static function new(): string
    {
        return (string) Str::ulid();
    }

    public static function isValid(mixed $id): bool
    {
        return is_string($id) && preg_match('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/', $id) === 1;
    }
}
