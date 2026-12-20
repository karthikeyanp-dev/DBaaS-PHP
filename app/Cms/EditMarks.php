<?php

namespace App\Cms;

use Illuminate\Support\HtmlString;

/**
 * The attributes the editor finds the parts of a page by (BUILD-PLAN.md, architecture 2). Templates and building blocks
 * call these with their `$edit`: on public pages `$edit` is null and every one of them gives nothing, so visitors get
 * plain HTML.
 *
 *     data-cms-path="sections.01J….cards.01J….title" data-cms-kind="text"   a field, as Operations names it, with dots
 *     data-cms-section="01J…" data-cms-type="cardsGrid"                     a section ("hero" for the top of the page)
 *     data-cms-list="sections.01J….cards"  /  data-cms-item="01J…"          a list and each of its items
 *     data-cms-hidden                                                       hidden from visitors, shown in the editor
 */
final class EditMarks
{
    /** @param  array<string, mixed>|null  $edit */
    public static function field(?array $edit, string $path, string $kind): HtmlString
    {
        return self::marks($edit, ['data-cms-path' => $path, 'data-cms-kind' => $kind]);
    }

    /**
     * @param  array<string, mixed>|null  $edit
     * @param  array<array-key, mixed>  $section
     */
    public static function section(?array $edit, array $section, string $id, string $type): HtmlString
    {
        return self::marks($edit, ['data-cms-section' => $id, 'data-cms-type' => $type, 'data-cms-hidden' => ($section['hidden'] ?? false) === true]);
    }

    /** @param  array<string, mixed>|null  $edit */
    public static function list(?array $edit, string $path): HtmlString
    {
        return self::marks($edit, ['data-cms-list' => $path]);
    }

    /**
     * @param  array<string, mixed>|null  $edit
     * @param  array<array-key, mixed>  $item
     */
    public static function item(?array $edit, array $item): HtmlString
    {
        return self::marks($edit, ['data-cms-item' => is_string($item['id'] ?? null) ? $item['id'] : '', 'data-cms-hidden' => ($item['hidden'] ?? false) === true]);
    }

    /**
     * The items visitors see: hidden ones are left out, except in the editor.
     *
     * @param  array<string, mixed>|null  $edit
     * @return list<array<array-key, mixed>>
     */
    public static function shown(mixed $items, ?array $edit): array
    {
        if (! is_array($items)) {
            return [];
        }

        return array_values(array_filter($items, fn (mixed $item): bool => is_array($item) && ($edit !== null || ($item['hidden'] ?? false) !== true)));
    }

    /**
     * @param  array<string, mixed>|null  $edit
     * @param  array<string, string|bool>  $attributes
     */
    private static function marks(?array $edit, array $attributes): HtmlString
    {
        if ($edit === null) {
            return new HtmlString('');
        }

        $html = '';
        foreach ($attributes as $name => $value) {
            if ($value === true) {
                $html .= " {$name}";
            } elseif (is_string($value)) {
                $html .= ' '.$name.'="'.e($value).'"';
            }
        }

        return new HtmlString(ltrim($html));
    }
}
