<?php

namespace App\Cms;

use App\Cms\Fields\GroupField;
use App\Cms\Fields\ListField;
use App\Cms\Fields\SectionField;
use App\Cms\Fields\SectionsField;

/**
 * What the Publish window lists for a page: what differs between what visitors see and the draft, one line per changed
 * field, in the words of the definitions ("Top of the page › Main heading", "Cards “Our values” › Card 2 › Title"). Each line keeps
 * the path of the field, so "Show me" can take the person there.
 */
final class Changes
{
    private const string BETWEEN = ' › ';

    /**
     * @param  array<array-key, mixed>|null  $published  null for a page that was never published
     * @param  array<array-key, mixed>  $draft
     * @return list<array{path: string, label: string}>
     */
    public static function between(DocumentType $type, ?array $published, array $draft): array
    {
        if ($published === null) {
            return [['path' => '', 'label' => 'A new page: nothing of it is live yet.']];
        }

        $lines = [];
        self::fields($type->all(), $published, $draft, '', '', $lines);

        return $lines;
    }

    /**
     * @param  array<string, Field>  $fields
     * @param  array<array-key, mixed>  $before
     * @param  array<array-key, mixed>  $after
     * @param  list<array{path: string, label: string}>  $lines
     */
    private static function fields(array $fields, array $before, array $after, string $path, string $label, array &$lines): void
    {
        foreach ($fields as $name => $field) {
            $old = $before[$name] ?? null;
            $new = $after[$name] ?? null;
            if (JsonContent::same(self::normal($old), self::normal($new))) {
                continue;
            }

            $here = Path::join($path, $name);
            match (true) {
                $field instanceof SectionField => self::fields($field->fields(), self::map($old), self::map($new), $here, $field->label, $lines),
                $field instanceof GroupField => self::fields($field->fields, self::map($old), self::map($new), $here, self::join($label, $field->label), $lines),
                $field instanceof ListField => self::items($field, self::list($old), self::list($new), $here, $label, $lines),
                $field instanceof SectionsField => self::sections(self::list($old), self::list($new), $here, $lines),
                default => $lines[] = ['path' => $here, 'label' => self::join($label, $field->label)],
            };
        }
    }

    /**
     * @param  list<array<array-key, mixed>>  $before
     * @param  list<array<array-key, mixed>>  $after
     * @param  list<array{path: string, label: string}>  $lines
     */
    private static function items(ListField $list, array $before, array $after, string $path, string $label, array &$lines): void
    {
        // "Card 2" names the list already: "Cards › Card 2 › Title" would say it twice. An item of one field, such as a
        // button, is named by the item alone: "Button 1", not "Button 1 › Button".
        $one = $list->describe()['one'] ?? 'Item';
        $old = self::byId($before);
        $itemFields = $list->itemFields();
        $only = count($itemFields) === 1 ? reset($itemFields)->label : null;
        $fields = [...$itemFields, 'hidden' => Field::toggle('Hidden from visitors')];

        foreach ($after as $position => $item) {
            $id = (string) ($item['id'] ?? '');
            $name = self::join($label, $one.' '.($position + 1));
            if (! isset($old[$id])) {
                $lines[] = ['path' => Path::join($path, $id), 'label' => "{$name}: added"];

                continue;
            }

            $from = count($lines);
            self::fields($fields, $old[$id], $item, Path::join($path, $id), $name, $lines);
            for ($line = $from; $only !== null && $line < count($lines); $line++) {
                if ($lines[$line]['label'] === self::join($name, $only)) {
                    $lines[$line]['label'] = $name;
                }
            }
        }

        $new = self::byId($after);
        foreach ($before as $item) {
            if (! isset($new[(string) ($item['id'] ?? '')])) {
                $lines[] = ['path' => $path, 'label' => self::join($label, "{$one} deleted")];
            }
        }

        if (self::order($before, $new) !== self::order($after, $old)) {
            $lines[] = ['path' => $path, 'label' => self::join($label, $list->label).': in a new order'];
        }
    }

    /**
     * @param  list<array<array-key, mixed>>  $before
     * @param  list<array<array-key, mixed>>  $after
     * @param  list<array{path: string, label: string}>  $lines
     */
    private static function sections(array $before, array $after, string $path, array &$lines): void
    {
        $old = self::byId($before);

        foreach ($after as $section) {
            $id = (string) ($section['id'] ?? '');
            $type = is_string($section['type'] ?? null) && Sections::has($section['type']) ? Sections::get($section['type']) : null;
            if ($type === null) {
                continue;
            }

            // Its heading names it, whether the section has one of its own or one in its introduction.
            $heading = $section['heading'] ?? (is_array($section['intro'] ?? null) ? ($section['intro']['heading'] ?? null) : null);
            $name = $type->label.(is_string($heading) && trim($heading) !== '' ? " “{$heading}”" : '');
            if (! isset($old[$id])) {
                $lines[] = ['path' => Path::join($path, $id), 'label' => "{$name}: added"];
            } else {
                self::fields([...$type->all(), 'hidden' => Field::toggle('Hidden from visitors')], $old[$id], $section, Path::join($path, $id), $name, $lines);
            }
        }

        $new = self::byId($after);
        foreach ($before as $section) {
            if (! isset($new[(string) ($section['id'] ?? '')])) {
                $type = is_string($section['type'] ?? null) && Sections::has($section['type']) ? Sections::get($section['type'])->label : 'A section';
                $lines[] = ['path' => '', 'label' => "{$type}: deleted"];
            }
        }

        if (self::order($before, $new) !== self::order($after, $old)) {
            $lines[] = ['path' => '', 'label' => 'The sections are in a new order'];
        }
    }

    private static function join(string $label, string $part): string
    {
        return $label === '' ? $part : $label.self::BETWEEN.$part;
    }

    /** Empty and "no" are nothing, as in Operations. */
    private static function normal(mixed $value): mixed
    {
        return $value === '' || $value === false || $value === [] ? null : $value;
    }

    /** @return array<array-key, mixed> */
    private static function map(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /** @return list<array<array-key, mixed>> */
    private static function list(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, is_array(...))) : [];
    }

    /**
     * @param  list<array<array-key, mixed>>  $items
     * @return array<string, array<array-key, mixed>>
     */
    private static function byId(array $items): array
    {
        $byId = [];
        foreach ($items as $item) {
            $byId[(string) ($item['id'] ?? '')] = $item;
        }

        return $byId;
    }

    /**
     * The ids of the items that are in both lists, in the order of the first.
     *
     * @param  list<array<array-key, mixed>>  $items
     * @param  array<string, mixed>  $other
     * @return list<string>
     */
    private static function order(array $items, array $other): array
    {
        $ids = [];
        foreach ($items as $item) {
            $id = (string) ($item['id'] ?? '');
            if (isset($other[$id])) {
                $ids[] = $id;
            }
        }

        return $ids;
    }
}
