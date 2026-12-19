<?php

namespace App\Cms;

use InvalidArgumentException;

/**
 * The 36 line icons of the design, read from design/icons/ (design/README.md, "Icons"). The file name is the name used
 * in the content. Five of them belong to the interface (header, accordion, drop-downs) and are never offered to editors.
 *
 * design/icons/ therefore goes up with every release.
 */
final class Icons
{
    /** For the interface only: not offered to editors, refused in content. */
    public const array INTERFACE = ['menu', 'close', 'plus', 'minus', 'chevron-down'];

    /** @var array<string, string> */
    private static array $svgs = [];

    public static function directory(): string
    {
        return dirname(__DIR__, 2).'/design/icons';
    }

    /** @return list<string> every icon, A to Z */
    public static function all(): array
    {
        $names = array_map(
            fn (string $file) => basename($file, '.svg'),
            glob(self::directory().'/*.svg') ?: [],
        );
        sort($names);

        return $names;
    }

    /** @return list<string> the icons content may use, A to Z */
    public static function forEditors(): array
    {
        return array_values(array_diff(self::all(), self::INTERFACE));
    }

    public static function exists(string $name): bool
    {
        return preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $name) === 1 && is_file(self::directory()."/{$name}.svg");
    }

    /**
     * The icon as inline SVG, hidden from screen readers (the words beside it say what it means), with the given
     * attributes on its <svg> element. Its width and height of 24 can be changed by a class.
     *
     * @param  array<string, string>  $attributes
     */
    public static function svg(string $name, array $attributes = []): string
    {
        if (! self::exists($name)) {
            throw new InvalidArgumentException("There is no icon called '{$name}' in design/icons.");
        }

        $svg = self::$svgs[$name] ??= trim((string) file_get_contents(self::directory()."/{$name}.svg"));

        $extra = '';
        foreach (['aria-hidden' => 'true', 'focusable' => 'false', ...$attributes] as $key => $value) {
            $extra .= ' '.$key.'="'.htmlspecialchars($value, ENT_QUOTES | ENT_HTML5).'"';
        }

        return preg_replace('/^<svg\b/', '<svg'.$extra, $svg, 1) ?? $svg;
    }
}
