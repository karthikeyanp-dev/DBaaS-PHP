<?php

namespace App\Cms;

use App\Cms\Fields\GroupField;
use App\Cms\Fields\SectionField;

/** Checks an object (a section, a group, a list item) against the fields that may be in it. */
final class Shape
{
    /**
     * @param  array<string, Field>  $fields
     * @param  list<string>  $extra  other keys that may be there, checked by the caller (id, type, hidden)
     */
    public static function object(array $fields, mixed $value, string $path, Problems $problems, Check $check, array $extra = []): void
    {
        if (! is_array($value) || ($value !== [] && array_is_list($value))) {
            $problems->add($path, 'This must be a group of fields.');

            return;
        }

        foreach (array_keys($value) as $key) {
            if (! isset($fields[$key]) && ! in_array($key, $extra, true)) {
                $problems->add(Path::join($path, (string) $key), "There is no field called '{$key}' here.");
            }
        }

        foreach ($fields as $name => $field) {
            $at = Path::join($path, $name);
            $present = array_key_exists($name, $value) && $value[$name] !== null;

            if ($present) {
                $field->check($value[$name], $at, $problems, $field->applies($value) ? $check : Check::Save);
            } elseif ($check === Check::Publish && $field->applies($value)) {
                $field->checkMissing($at, $problems);
            }
        }
    }

    /**
     * @param  array<string, Field>  $fields
     * @param  array<array-key, mixed>  $value
     * @return array<array-key, mixed>
     */
    public static function withIds(array $fields, array $value): array
    {
        foreach ($fields as $name => $field) {
            if (array_key_exists($name, $value)) {
                $value[$name] = $field->withIds($value[$name]);
            }
        }

        return $value;
    }

    /**
     * The values with the default of every field that is left out, also inside groups and the top of the page, such
     * as the words for screen readers in the menu. Lists are not filled: their items come with their values.
     *
     * @param  array<string, Field>  $fields
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public static function filled(array $fields, array $values): array
    {
        foreach ($fields as $name => $field) {
            $present = array_key_exists($name, $values) && $values[$name] !== null;
            $inner = match (true) {
                $field instanceof GroupField => $field->fields,
                $field instanceof SectionField => $field->fields(),
                default => null,
            };

            if ($inner !== null) {
                if ($present && ! is_array($values[$name])) {
                    continue;
                }
                $filled = self::filled($inner, $present ? $values[$name] : []);
                if ($present || $filled !== []) {
                    $values[$name] = $filled;
                }
            } elseif (! $present && $field->defaultValue() !== null) {
                $values[$name] = $field->defaultValue();
            }
        }

        return $values;
    }
}
