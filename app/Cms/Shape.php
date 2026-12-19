<?php

namespace App\Cms;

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
     * @param  array<string, Field>  $fields
     * @return array<string, mixed> the default of every field that has one
     */
    public static function defaults(array $fields): array
    {
        $values = [];
        foreach ($fields as $name => $field) {
            if ($field->defaultValue() !== null) {
                $values[$name] = $field->defaultValue();
            }
        }

        return $values;
    }
}
