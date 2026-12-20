<?php

namespace App\Cms;

use App\Cms\Fields\GroupField;
use App\Cms\Fields\LinkField;
use App\Cms\Fields\ListField;
use App\Cms\Fields\LongTextField;
use App\Cms\Fields\ParagraphField;
use App\Cms\Fields\SectionField;
use App\Cms\Fields\SectionsField;
use App\Cms\Fields\TextField;

/**
 * The text of a document that visitors can read on its page, for search (docs/site-behaviour.md, "Search"): the words of
 * its fields, long text included, and of its links, in order, from the definition. Settings of sections (such as anchors)
 * and everything hidden are left out, and so are the title (search keeps it apart), the words for search engines and the
 * words a service shows on its cards on other pages. The vacancies and certificates a page shows are added when it is
 * searched (Phase 4), so that a closed role is gone at once.
 */
final class SearchText
{
    /** Fields of a document whose words are not read on its own page, or are kept apart. */
    private const array LEFT_OUT = ['title', 'seo', 'cardTitle', 'cardSummary'];

    /** @param  array<array-key, mixed>  $content */
    public static function of(DocumentType $type, array $content): string
    {
        $words = [];
        self::collect(array_diff_key($type->all(), array_flip(self::LEFT_OUT)), $content, $words);

        return self::sentences($words);
    }

    /**
     * The words of a vacancy or certificate that a page shows (App\Cms\GoLive): those of its definition, as for a page.
     *
     * @param  array<string, Field>  $fields
     * @param  array<array-key, mixed>  $content
     */
    public static function ofEntry(array $fields, array $content): string
    {
        $words = [];
        self::collect($fields, $content, $words);

        return self::sentences($words);
    }

    /**
     * One text from lines, each ending like a sentence, so that an excerpt over several of them reads well.
     *
     * @param  list<string>  $lines
     */
    public static function sentences(array $lines): string
    {
        $sentences = [];
        foreach ($lines as $line) {
            foreach (preg_split('/\R/u', $line) ?: [] as $part) {
                $part = trim((string) preg_replace('/\s+/u', ' ', $part));
                if ($part !== '') {
                    $sentences[] = preg_match('/[.!?:;,…]$/u', $part) === 1 ? $part : $part.'.';
                }
            }
        }

        return implode(' ', $sentences);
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
                $field instanceof LongTextField => $words[] = RichText::plainText($value),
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
