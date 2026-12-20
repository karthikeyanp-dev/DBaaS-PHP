<?php

namespace App\Cms;

use App\Forms\FormSources;
use App\Forms\Turnstile;
use App\Models\Document;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

/**
 * Draws pages and sections with the website's Blade templates (BUILD-PLAN.md, architecture 2). Everything a page
 * needs is loaded first by App\Cms\PageData, with the parts on every page (App\Cms\SiteParts); the templates then only
 * read arrays. The same templates draw the public page ($edit null) and the editor's canvas ($edit set), and one
 * section on its own for the editor, which swaps it into the canvas after a change that is not typing.
 *
 * Every template gets $shared: the company details, the menu, the words of the website, the words for screen readers,
 * the breadcrumb, the roles open today (for a job board) and the address being drawn. The words for screen readers are
 * also shared with every view as $spoken, for the small components that draw links.
 */
final class Draw
{
    /** The template of a kind of section: cardsGrid is resources/views/sections/cards-grid.blade.php. */
    public static function view(string $type): string
    {
        return 'sections.'.Str::kebab($type);
    }

    /**
     * A whole page for visitors (from what is published) or for the editor (from the draft).
     *
     * @param  array<string, mixed>|null  $edit  ['document' => id] in the editor, null for visitors
     * @param  array<string, mixed>|null  $form  what a form sent without JavaScript came to (App\Forms\FormAnswer::state()),
     *                                           drawn into the page's form
     */
    public static function page(Document $document, ?array $edit = null, ?array $form = null): string
    {
        $data = self::load($document, $edit === null);
        $data['shared']['form'] = $edit === null ? $form : null;

        return View::make(self::template($document), [...$data, 'edit' => $edit])->render();
    }

    /**
     * The template a document is drawn with.
     *
     * @return 'site.policy'|'site.page'
     */
    public static function template(Document $document): string
    {
        return $document->kind === 'policy' ? 'site.policy' : 'site.page';
    }

    /**
     * Everything a page's template gets but $edit, loaded: after this, drawing it asks the database nothing.
     *
     * @return array{page: array<array-key, mixed>, shared: array<string, mixed>}
     */
    public static function load(Document $document, bool $forVisitors = true): array
    {
        $content = $forVisitors ? ($document->published ?? []) : $document->draft;
        $type = $document->type();
        [$data, $shared] = self::prepare($document, [$type->all(), $content], $forVisitors);
        $shared['head'] = self::head($content, $shared['site']);

        return ['page' => $data->page($type, $content), 'shared' => $shared];
    }

    /** The finished "Page not found" page, with the header and footer, from what is published. */
    public static function notFound(): string
    {
        [, $shared] = self::prepare(null, null, true);
        $notFound = is_array($shared['site']['notFound'] ?? null) ? $shared['site']['notFound'] : [];
        $shared['head'] = self::head(['title' => $notFound['heading'] ?? ''], $shared['site']);

        return View::make('site.not-found', ['shared' => $shared, 'edit' => null])->render();
    }

    /**
     * The search page, with the header and footer, from what is published (App\Http\Controllers\Site\SearchController).
     *
     * @param  array{query: string, tooShort: bool, results: list<array{address: string, title: string, excerpt: string}>|null}  $search
     */
    public static function search(array $search): string
    {
        [, $shared] = self::prepare(null, null, true);
        $words = is_array($shared['wording']['search'] ?? null) ? $shared['wording']['search'] : [];
        $shared['head'] = self::head(['title' => $words['heading'] ?? ''], $shared['site']);
        $shared['current'] = '/search';

        return View::make('site.search', ['shared' => $shared, 'search' => $search, 'edit' => null])->render();
    }

    /**
     * One section of the draft, for the editor: "hero" or the id of a section.
     *
     * @param  array<string, mixed>  $edit
     */
    public static function section(Document $document, string $key, array $edit): ?string
    {
        $content = $document->draft;

        if ($key === 'hero') {
            $hero = is_array($content['hero'] ?? null) ? $content['hero'] : [];
            $fields = Hero::section()->all();
            [$data, $shared] = self::prepare($document, [$fields, $hero], false, $content);

            return View::make('sections.hero', [
                'section' => $data->resolve($fields, $hero),
                'path' => 'hero',
                'shared' => $shared,
                'edit' => $edit,
            ])->render();
        }

        foreach (is_array($content['sections'] ?? null) ? $content['sections'] : [] as $section) {
            if (is_array($section) && ($section['id'] ?? null) === $key && is_string($section['type'] ?? null)
                && Sections::has($section['type']) && View::exists(self::view($section['type']))) {
                $fields = Sections::get($section['type'])->all();
                [$data, $shared] = self::prepare($document, [$fields, $section], false, $content);

                // @phpstan-ignore argument.type (View::exists() above checked the template)
                return View::make(self::view($section['type']), [
                    'section' => $data->resolve($fields, $section),
                    'path' => 'sections.'.$key,
                    'shared' => $shared,
                    'edit' => $edit,
                ])->render();
            }
        }

        return null;
    }

    /**
     * The title and description in the head (docs/site-behaviour.md, "Pages, breadcrumbs and SEO"): the page's own, else
     * its name with the ending of every title, and the description of the company details. Phase 4 adds the page's own
     * introduction as a description, the share picture and the rest.
     *
     * @param  array<array-key, mixed>  $content
     * @param  array<array-key, mixed>  $site
     * @return array{title: string, description: string}
     */
    private static function head(array $content, array $site): array
    {
        $seo = is_array($content['seo'] ?? null) ? $content['seo'] : [];
        $defaults = is_array($site['seo'] ?? null) ? $site['seo'] : [];
        $title = trim((string) ($seo['title'] ?? ''));
        $description = trim((string) ($seo['description'] ?? ''));

        return [
            'title' => $title !== '' ? $title : trim(trim((string) ($content['title'] ?? '')).' '.trim((string) ($defaults['titleEnding'] ?? ''))),
            'description' => $description !== '' ? $description : trim((string) ($defaults['description'] ?? '')),
        ];
    }

    /**
     * Loads what is drawn together with the parts on every page, and makes $shared.
     *
     * @param  array{0: array<string, Field>, 1: array<array-key, mixed>}|null  $part  what is drawn, or null for no page
     * @param  array<array-key, mixed>|null  $content  the whole document, when $part is only a piece of it
     * @return array{0: PageData, 1: array<string, mixed>}
     */
    private static function prepare(?Document $document, ?array $part, bool $forVisitors, ?array $content = null): array
    {
        $contents = SiteParts::contents($forVisitors);
        $content ??= $part[1] ?? [];
        $data = PageData::loadParts(
            [...($part === null ? [] : [$part]), ...SiteParts::parts($contents)],
            $forVisitors,
            withVacancies: self::has($part[1] ?? [], 'jobBoard') || self::has($part[1] ?? [], 'form'),
        );

        $slug = $document === null ? null : ($forVisitors ? $document->live_slug : ($document->live_slug ?? $document->draft_slug));
        $shared = SiteParts::shared($data, $contents, Document::address($slug));
        $shared['breadcrumb'] = $document === null ? [] : Breadcrumb::of($document, $content, $shared['menu'], $forVisitors);
        $shared['vacancies'] = $data->vacancies();
        $shared['formSources'] = self::has($part[1] ?? [], 'form') ? FormSources::of() : ['services' => [], 'certificates' => []];
        // The page asks Cloudflare for its check only when both keys are set (App\Forms\Turnstile).
        $shared['turnstileKey'] = $forVisitors ? Turnstile::siteKey() : null;
        $shared['current'] = Document::address($slug);

        View::share('spoken', $shared['spoken']);

        return [$data, $shared];
    }

    /**
     * Whether the content has a section of this kind: the content of a page, or a section itself.
     *
     * @param  array<array-key, mixed>  $content
     */
    private static function has(array $content, string $type): bool
    {
        if (($content['type'] ?? null) === $type) {
            return true;
        }

        foreach (is_array($content['sections'] ?? null) ? $content['sections'] : [] as $section) {
            if (is_array($section) && ($section['type'] ?? null) === $type) {
                return true;
            }
        }

        return false;
    }
}
