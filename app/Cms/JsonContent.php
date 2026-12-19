<?php

namespace App\Cms;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use JsonException;
use RuntimeException;

/**
 * Content stored as JSON and read in PHP (BUILD-PLAN.md, "Database"): never queried with the database's JSON
 * functions. Letters and slashes are kept as they are, so the text in the database stays readable in phpMyAdmin.
 *
 * @implements CastsAttributes<array<array-key, mixed>|null, array<array-key, mixed>|null>
 */
final class JsonContent implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        return $value === null ? null : self::decode((string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : self::encode($value);
    }

    public static function encode(mixed $value): string
    {
        try {
            return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $e) {
            throw new RuntimeException('This content cannot be stored: '.$e->getMessage(), previous: $e);
        }
    }

    /** @return array<array-key, mixed> */
    public static function decode(string $json): array
    {
        $value = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return is_array($value) ? $value : [];
    }

    /**
     * True for the same content: names in another order count as the same, items in another order do not. Used for
     * "Saved. Everything is live", which compares the content rather than version numbers.
     */
    public static function same(mixed $a, mixed $b): bool
    {
        return self::encode(self::sorted($a)) === self::encode(self::sorted($b));
    }

    private static function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        if (! array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return array_map(self::sorted(...), $value);
    }
}
