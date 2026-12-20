<?php

namespace App\Cms;

use App\Cms\Fields\GroupField;
use App\Cms\Fields\LinkField;
use App\Cms\Fields\ListField;
use App\Cms\Fields\ParagraphField;
use App\Cms\Fields\SectionField;
use App\Cms\Fields\SectionsField;
use App\Cms\Fields\TextField;

/**
 * The text of a document that visitors can read, for search (docs/site-behaviour.md, "Search"): the words of its fields
 * and of its links, in order, from the definition. Settings of sections (such as anchors) and everything hidden are left
 * out. Long text, services, certificates and vacancies are added with their kinds in Phases 3 and 5.
 */
final class SearchText
{
    /** @param  array<array-key, mixed>  $content */
    public static function of(DocumentType $type, array $content): string
    {
        $fields = $type->all();
        $words = [];

        foreach (['hero', 'sections'] as $name) {
            if (isset($fields[$name], $content[$name])) {
                self::collect([$name => $fields[$name]], [$name => $content[$name]], $words);
            }
        }

        return trim(preg_replace('/\s+/u', ' ', implode("\n", $words)) ?? '');
    }

    /**
     * @param  array<string, Field>  $fields
     * @param  array<array-key, mixed>  $values
     * @param  list<string>  $words
     */
    private static function collect(array $fields, array $values, array &$words): void
    {
        foreach ($fields as $name => $field) {
            $value = $values[$name] ?? null;

            match (true) {
                $field instanceof TextField, $field instanceof ParagraphField => is_string($value) && trim($value) !== '' ? $words[] = $value : null,
                $field instanceof LinkField => is_array($value) && is_string($value['label'] ?? null) ? $words[] = $value['label'] : null,
                $field instanceof GroupField => is_array($value) ? self::collect($field->fields, $value, $words) : null,
                $field instanceof SectionField => is_array($value) ? self::collect($field->section->fieldsOnly(), $value, $words) : null,
                $field instanceof ListField => self::items($field->itemFields(), $value, $words),
                $field instanceof SectionsField => self::sections($value, $words),
                default => null,
            };
        }
    }

    /**
     * @param  array<string, Field>  $fields
     * @param  list<string>  $words
     */
    private static function items(array $fields, mixed $items, array &$words): void
    {
        foreach (is_array($items) ? $items : [] as $item) {
            if (is_array($item) && ($item['hidden'] ?? false) !== true) {
                self::collect($fields, $item, $words);
            }
        }
    }

    /** @param  list<string>  $words */
    private static function sections(mixed $sections, array &$words): void
    {
        foreach (is_array($sections) ? $sections : [] as $section) {
            if (is_array($section) && ($section['hidden'] ?? false) !== true
                && is_string($section['type'] ?? null) && Sections::has($section['type'])) {
                self::collect(Sections::get($section['type'])->fieldsOnly(), $section, $words);
            }
        }
    }
}
