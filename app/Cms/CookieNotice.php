<?php

namespace App\Cms;

/**
 * What the cookie notice says (docs/site-behaviour.md, "Header, footer and cookies"), from site.cookies as it is
 * published. Null when a visitor could not choose freely: a word they need is missing, or no optional kind has a name.
 * Then there is no notice and no footer link, and nothing optional is ever loaded. The text of the settings window,
 * "Always on" and the policy link may be left empty.
 */
final class CookieNotice
{
    /** The kinds of cookies that are off until a visitor switches them on, in the order of the cookie. */
    public const array KINDS = ['analytics', 'functional'];

    /** The words the notice cannot do without. */
    private const array NEEDED = ['heading', 'body', 'acceptLabel', 'rejectLabel', 'settingsLabel', 'footerLabel', 'choicesHeading', 'saveLabel', 'closeLabel'];

    /**
     * @param  array<array-key, mixed>  $site  the company details as App\Cms\SiteParts gives them
     * @return array{heading: string, body: string, acceptLabel: string, rejectLabel: string, settingsLabel: string, footerLabel: string, choicesHeading: string, choicesBody: string, saveLabel: string, closeLabel: string, alwaysOnLabel: string, necessary: array{name: string, description: string}, kinds: list<array{key: string, name: string, description: string}>, policy: array{href: string, label: string, newTab: bool}|null}|null
     */
    public static function of(array $site): ?array
    {
        $words = is_array($site['cookies'] ?? null) ? $site['cookies'] : [];
        $text = fn (mixed $value): string => is_string($value) ? trim($value) : '';
        $group = fn (string $key): array => [
            'name' => $text(is_array($words[$key] ?? null) ? ($words[$key]['name'] ?? null) : null),
            'description' => $text(is_array($words[$key] ?? null) ? ($words[$key]['description'] ?? null) : null),
        ];

        $kinds = [];
        foreach (self::KINDS as $key) {
            if ($group($key)['name'] !== '') {
                $kinds[] = ['key' => $key, ...$group($key)];
            }
        }

        $needed = [
            ...array_map(fn (string $key): string => $text($words[$key] ?? null), self::NEEDED),
            ...array_values($group('necessary')),
            ...array_column($kinds, 'description'),
        ];
        if ($kinds === [] || in_array('', $needed, true)) {
            return null;
        }

        $link = is_array($words['policyLink'] ?? null) ? $words['policyLink'] : [];
        $href = $link['href'] ?? null;
        $label = $text($link['label'] ?? null);

        $word = fn (string $key): string => $text($words[$key] ?? null);

        return [
            'heading' => $word('heading'),
            'body' => $word('body'),
            'acceptLabel' => $word('acceptLabel'),
            'rejectLabel' => $word('rejectLabel'),
            'settingsLabel' => $word('settingsLabel'),
            'footerLabel' => $word('footerLabel'),
            'choicesHeading' => $word('choicesHeading'),
            'saveLabel' => $word('saveLabel'),
            'closeLabel' => $word('closeLabel'),
            'choicesBody' => $word('choicesBody'),
            'alwaysOnLabel' => $word('alwaysOnLabel'),
            'necessary' => $group('necessary'),
            'kinds' => $kinds,
            'policy' => is_string($href) && $href !== '' && $label !== '' ? ['href' => $href, 'label' => $label, 'newTab' => ($link['newTab'] ?? false) === true] : null,
        ];
    }
}
