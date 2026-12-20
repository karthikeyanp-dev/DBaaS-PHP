<?php

namespace App\Cms;

use App\Cms\Fields\ChoiceField;
use App\Cms\Fields\ListField;
use App\Models\Document;

/**
 * The parts of the website on every page: the company details (site), the menu and footer (menu) and the words of the
 * website (wording). Visitors get what is published; the editor gets the drafts, so a change to the menu can be seen
 * before it goes live (docs/decisions.md, "Header, footer and phone bar"). App\Cms\PageData loads what they point at
 * together with the page; shared() gives the templates the finished arrays:
 *
 *     site      the company details, with addressLine ("34 Snow Hill, Wolverhampton, WV2 4AG") and the name of each
 *               social network
 *     menu      the menu and footer; an item or link whose page is not live is left out, with what is under it.
 *               Each item says whether it is the page being drawn (here) and whether it or one below it is (within).
 *     wording   the words of the website
 *     spoken    the words for screen readers (menu.spoken)
 */
final class SiteParts
{
    public const array KINDS = ['site', 'menu', 'wording'];

    /**
     * The content of each part, empty when there is none.
     *
     * @return array<string, array<array-key, mixed>>
     */
    public static function contents(bool $forVisitors): array
    {
        $found = array_fill_keys(self::KINDS, []);
        $query = Document::query()->whereIn('kind', self::KINDS)->whereNull('deleted_at')->orderBy('created_at')->orderBy('id');
        if ($forVisitors) {
            $query->whereNotNull('published');
        }

        foreach ($query->get() as $document) {
            if ($found[$document->kind] === []) {
                $found[$document->kind] = ($forVisitors ? $document->published : $document->draft) ?? [];
            }
        }

        return $found;
    }

    /**
     * The definitions and contents, for App\Cms\PageData::loadParts().
     *
     * @param  array<string, array<array-key, mixed>>  $contents
     * @return list<array{0: array<string, Field>, 1: array<array-key, mixed>}>
     */
    public static function parts(array $contents): array
    {
        return array_map(fn (string $kind): array => [Documents::get($kind)->all(), $contents[$kind] ?? []], self::KINDS);
    }

    /**
     * @param  array<string, array<array-key, mixed>>  $contents
     * @return array{site: array<array-key, mixed>, menu: array<array-key, mixed>, wording: array<array-key, mixed>, spoken: array<array-key, mixed>}
     */
    public static function shared(PageData $data, array $contents, ?string $current = null): array
    {
        $site = $data->resolve(Documents::get('site')->all(), $contents['site'] ?? []);
        $menu = $data->resolve(Documents::get('menu')->all(), $contents['menu'] ?? []);

        $address = is_array($site['address'] ?? null) ? $site['address'] : [];
        $site['addressLine'] = implode(', ', array_filter(
            array_map(fn (string $line): string => trim((string) ($address[$line] ?? '')), ['line1', 'line2', 'town', 'postcode']),
            fn (string $line): bool => $line !== '',
        ));

        $network = Documents::get('site')->all()['social'];
        $names = $network instanceof ListField && ($choice = $network->itemFields()['network'] ?? null) instanceof ChoiceField ? $choice->names() : [];
        $site['social'] = array_values(array_filter(array_map(
            fn (mixed $link): ?array => is_array($link) && is_string($link['address'] ?? null) && $link['address'] !== ''
                ? [...$link, 'name' => $names[$link['network'] ?? ''] ?? (string) ($link['network'] ?? '')]
                : null,
            is_array($site['social'] ?? null) ? $site['social'] : [],
        )));

        $menu['mainMenu'] = self::items($menu['mainMenu'] ?? [], $current);
        $menu['policyLinks'] = self::items($menu['policyLinks'] ?? [], $current);
        $menu['footerColumns'] = array_values(array_filter(array_map(function (mixed $column) use ($current): ?array {
            if (! is_array($column)) {
                return null;
            }
            $column['links'] = self::items($column['links'] ?? [], $current);

            return $column['links'] === [] ? null : $column;
        }, is_array($menu['footerColumns'] ?? null) ? $menu['footerColumns'] : [])));

        return [
            'site' => $site,
            'menu' => $menu,
            'wording' => $data->resolve(Documents::get('wording')->all(), $contents['wording'] ?? []),
            'spoken' => is_array($menu['spoken'] ?? null) ? $menu['spoken'] : [],
        ];
    }

    /**
     * Menu items and links that can be followed: with words and a live page. What is under one that cannot goes too.
     *
     * @return list<array<array-key, mixed>>
     */
    private static function items(mixed $items, ?string $current = null): array
    {
        $kept = [];

        foreach (is_array($items) ? $items : [] as $item) {
            $link = is_array($item) && is_array($item['link'] ?? null) ? $item['link'] : null;
            if ($link === null || ($link['href'] ?? null) === null || trim((string) ($link['label'] ?? '')) === '') {
                continue;
            }
            $item['here'] = $current !== null && $link['href'] === $current;
            $item['within'] = $item['here'];
            if (array_key_exists('children', $item)) {
                $item['children'] = self::items($item['children'], $current);
                foreach ($item['children'] as $child) {
                    $item['within'] = $item['within'] || $child['within'];
                }
            }
            $kept[] = $item;
        }

        return $kept;
    }
}
