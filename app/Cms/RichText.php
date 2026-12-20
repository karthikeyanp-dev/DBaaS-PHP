<?php

namespace App\Cms;

use App\Cms\Fields\LinkField;
use Closure;

/**
 * Long text is stored as a small tree of our own, never as HTML (docs/decisions.md, "Editing"). Only what is listed
 * here can exist, so there is nothing to clean before it is shown:
 *
 *     [ { type: paragraph, content: [inline…] },
 *       { type: heading, level: 2|3|4, content: [inline…] },
 *       { type: list, ordered: true|false, items: [[inline…], …] } ]
 *
 *     inline: { text, bold?: true, italic?: true }
 *           | { link: <a link target, see LinkField::isTarget>, newTab?: true, runs: [{ text, bold?, italic? }…] }
 *
 * A link to a page or a file keeps its id, so it survives a change of address.
 */
final class RichText
{
    /**
     * Calls $visit with the target of every link in the tree, such as ['document' => id] or 'https://…'.
     *
     * @param  Closure(mixed): void  $visit
     */
    public static function eachLink(mixed $blocks, Closure $visit): void
    {
        foreach (is_array($blocks) ? $blocks : [] as $block) {
            if (! is_array($block)) {
                continue;
            }
            $contents = ($block['type'] ?? null) === 'list' ? (is_array($block['items'] ?? null) ? $block['items'] : []) : [$block['content'] ?? []];
            foreach ($contents as $content) {
                foreach (is_array($content) ? $content : [] as $inline) {
                    if (is_array($inline) && array_key_exists('link', $inline)) {
                        $visit($inline['link']);
                    }
                }
            }
        }
    }

    /** @return list<string> what is wrong with the tree, empty when it can be stored */
    public static function problems(mixed $value): array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            return ['This long text cannot be read.'];
        }
        if (count($value) > 1000) {
            return ['This long text is too long: use 1,000 paragraphs, headings and lists at most.'];
        }

        foreach ($value as $block) {
            if (! self::isBlock($block)) {
                return ['This long text holds something that cannot be stored.'];
            }
        }

        return [];
    }

    /** The words only, one line per paragraph, heading or list item: for search and for "is it empty". */
    public static function plainText(mixed $value): string
    {
        if (! is_array($value)) {
            return '';
        }

        $lines = [];
        foreach ($value as $block) {
            if (! is_array($block)) {
                continue;
            }
            $parts = ($block['type'] ?? null) === 'list' ? (array) ($block['items'] ?? []) : [$block['content'] ?? []];
            foreach ($parts as $content) {
                $line = trim(self::words($content));
                if ($line !== '') {
                    $lines[] = $line;
                }
            }
        }

        return implode("\n", $lines);
    }

    private static function words(mixed $content): string
    {
        $words = '';
        foreach (is_array($content) ? $content : [] as $inline) {
            if (is_array($inline)) {
                $words .= isset($inline['link']) ? self::words($inline['runs'] ?? []) : (string) ($inline['text'] ?? '');
            }
        }

        return $words;
    }

    private static function isBlock(mixed $block): bool
    {
        if (! is_array($block)) {
            return false;
        }

        return match ($block['type'] ?? null) {
            'paragraph' => self::hasKeys($block, ['type', 'content']) && self::isContent($block['content']),
            'heading' => self::hasKeys($block, ['type', 'level', 'content'])
                && in_array($block['level'], [2, 3, 4], true) && self::isContent($block['content']),
            'list' => self::hasKeys($block, ['type', 'ordered', 'items']) && is_bool($block['ordered'])
                && is_array($block['items']) && array_is_list($block['items'])
                && count($block['items']) >= 1 && count($block['items']) <= 500
                && self::every($block['items'], self::isContent(...)),
            default => false,
        };
    }

    private static function isContent(mixed $content): bool
    {
        if (! is_array($content) || ! array_is_list($content) || count($content) > 500) {
            return false;
        }

        foreach ($content as $inline) {
            $isLink = is_array($inline) && array_key_exists('link', $inline);

            if ($isLink ? ! self::isLink($inline) : ! self::isRun($inline)) {
                return false;
            }
        }

        return true;
    }

    private static function isLink(mixed $inline): bool
    {
        return is_array($inline)
            && self::hasKeys($inline, ['link', 'runs'], ['newTab'])
            && LinkField::isTarget($inline['link'])
            && (! isset($inline['newTab']) || $inline['newTab'] === true)
            && is_array($inline['runs']) && array_is_list($inline['runs']) && $inline['runs'] !== []
            && self::every($inline['runs'], self::isRun(...));
    }

    private static function isRun(mixed $run): bool
    {
        return is_array($run)
            && self::hasKeys($run, ['text'], ['bold', 'italic'])
            && is_string($run['text']) && $run['text'] !== '' && mb_strlen($run['text']) <= 20_000
            && mb_check_encoding($run['text'], 'UTF-8') && preg_match('/[\x00-\x1F\x7F]/', $run['text']) !== 1
            && (! isset($run['bold']) || $run['bold'] === true)
            && (! isset($run['italic']) || $run['italic'] === true);
    }

    /**
     * PHP 8.3 has no array_all().
     *
     * @param  array<array-key, mixed>  $values
     * @param  callable(mixed): bool  $test
     */
    private static function every(array $values, callable $test): bool
    {
        foreach ($values as $value) {
            if (! $test($value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<array-key, mixed>  $value
     * @param  list<string>  $required
     * @param  list<string>  $optional
     */
    private static function hasKeys(array $value, array $required, array $optional = []): bool
    {
        foreach ($required as $key) {
            if (! array_key_exists($key, $value)) {
                return false;
            }
        }

        return array_diff(array_keys($value), $required, $optional) === [];
    }
}
