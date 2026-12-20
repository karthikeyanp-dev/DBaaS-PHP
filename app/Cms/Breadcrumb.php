<?php

namespace App\Cms;

use App\Models\Document;

/**
 * The line above a page's heading that says where it is (docs/site-behaviour.md, "Pages, breadcrumbs and SEO"): the home
 * page, then the pages above this one, then this one without a link. A service's page above it is the hub of its kind
 * (IT services); a policy stands under "Policies", without a link. The home page has none.
 *
 * Each step up is one small query; a loop of pages that point at each other stops where it would repeat.
 */
final class Breadcrumb
{
    /** How many pages above a page are followed. */
    private const int DEPTH = 4;

    /**
     * @param  array<array-key, mixed>  $content  the page as it is drawn (published or draft)
     * @param  array<array-key, mixed>  $menu  the menu as App\Cms\SiteParts gives it, for its words
     * @return list<array{label: string, href: ?string}>
     */
    public static function of(Document $document, array $content, array $menu, bool $forVisitors): array
    {
        $slug = $forVisitors ? $document->live_slug : ($document->live_slug ?? $document->draft_slug);
        if ($slug === Document::HOME || ! $document->type()->hasAddress) {
            return [];
        }

        $spoken = is_array($menu['spoken'] ?? null) ? $menu['spoken'] : [];
        $above = $document->kind === 'policy'
            ? [['label' => (string) ($spoken['policies'] ?? ''), 'href' => null]]
            : self::above($document->id, $content['parent'] ?? null, $forVisitors);

        $home = trim((string) ($menu['homeLabel'] ?? ''));
        $title = trim((string) ($content['title'] ?? ''));

        return array_values(array_filter([
            ['label' => $home, 'href' => '/'],
            ...$above,
            ['label' => $title, 'href' => null],
        ], fn (array $step): bool => trim($step['label']) !== ''));
    }

    /** @return list<array{label: string, href: ?string}> */
    private static function above(string $id, mixed $parent, bool $forVisitors): array
    {
        $steps = [];
        $seen = [$id => true];

        for ($depth = 0; $depth < self::DEPTH && is_string($parent) && Ids::isValid($parent) && ! isset($seen[$parent]); $depth++) {
            $seen[$parent] = true;
            $query = Document::query()->whereKey($parent)->where('kind', 'page');
            $page = ($forVisitors ? $query->live() : $query->whereNull('deleted_at'))->first(['id', 'live_slug', 'draft_slug', 'published', 'draft']);

            $slug = $page === null ? null : ($forVisitors ? $page->live_slug : ($page->live_slug ?? $page->draft_slug));
            if ($page === null || $slug === Document::HOME) {
                break;
            }

            $content = $forVisitors ? ($page->published ?? []) : ($page->published ?? $page->draft);
            array_unshift($steps, ['label' => (string) ($content['title'] ?? ''), 'href' => Document::address($slug)]);
            $parent = $content['parent'] ?? null;
        }

        return $steps;
    }
}
