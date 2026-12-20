<?php

namespace App\Cms;

use Illuminate\Support\Str;

/**
 * Long text (App\Cms\RichText) as HTML for visitors, after App\Cms\PageData has worked out its links. Every word is
 * escaped; only the few elements the tree can hold are made. Used by <x-cms.rich-text>, which draws the blocks.
 *
 * A link whose page is not there keeps its words without the link. A link that opens a new tab says so to screen
 * readers, in the words of menu.spoken.newTab.
 */
final class RichTextHtml
{
    /**
     * The words and links of one paragraph, heading or list item.
     *
     * @param  string  $newTab  what is said after a link that opens a new tab
     */
    public static function inlines(mixed $content, string $newTab = ''): string
    {
        $html = '';

        foreach (is_array($content) ? $content : [] as $inline) {
            if (! is_array($inline)) {
                continue;
            }
            if (! array_key_exists('runs', $inline)) {
                $html .= self::run($inline);

                continue;
            }

            $words = implode('', array_map(fn (mixed $run): string => is_array($run) ? self::run($run) : '', is_array($inline['runs']) ? $inline['runs'] : []));
            $href = is_string($inline['href'] ?? null) ? $inline['href'] : null;
            if ($href === null) {
                $html .= $words;

                continue;
            }

            $opensTab = ($inline['newTab'] ?? false) === true;
            $html .= '<a href="'.e($href).'"'.($opensTab ? ' target="_blank" rel="noopener"' : '').'>'.$words
                .($opensTab && trim($newTab) !== '' ? '<span class="sr-only"> ('.e($newTab).')</span>' : '').'</a>';
        }

        return $html;
    }

    /** The plain words of some inlines, for headings in a list of parts and for their anchors. */
    public static function words(mixed $content): string
    {
        $words = '';

        foreach (is_array($content) ? $content : [] as $inline) {
            if (is_array($inline) && is_array($inline['runs'] ?? null)) {
                $words .= self::words($inline['runs']);
            } elseif (is_array($inline) && is_string($inline['text'] ?? null)) {
                $words .= $inline['text'];
            }
        }

        return $words;
    }

    /**
     * The anchor of a heading, from its words, kept apart from the others on the page: "introduction-and-scope".
     *
     * @param  array<string, true>  $taken
     */
    public static function anchor(string $words, array &$taken): string
    {
        $base = Str::slug($words) ?: 'part';
        $anchor = $base;
        for ($number = 2; isset($taken[$anchor]); $number++) {
            $anchor = "{$base}-{$number}";
        }
        $taken[$anchor] = true;

        return $anchor;
    }

    /** @param  array<array-key, mixed>  $run */
    private static function run(array $run): string
    {
        $html = e(is_string($run['text'] ?? null) ? $run['text'] : '');
        if (($run['italic'] ?? false) === true) {
            $html = "<em>{$html}</em>";
        }

        return ($run['bold'] ?? false) === true ? "<strong>{$html}</strong>" : $html;
    }
}
