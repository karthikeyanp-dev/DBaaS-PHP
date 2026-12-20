<?php

namespace App\Cms;

use App\Models\Document;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

/**
 * Draws pages and sections with the website's Blade templates (BUILD-PLAN.md, architecture 2). Everything a page
 * needs is loaded first by App\Cms\PageData; the templates then only read arrays. The same templates draw the public
 * page ($edit null) and the editor's canvas ($edit set), and one section on its own for the editor, which swaps it into
 * the canvas after a change that is not typing.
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
     */
    public static function page(Document $document, ?array $edit = null): string
    {
        $content = $edit === null ? ($document->published ?? []) : $document->draft;
        $type = $document->type();
        $data = PageData::load($type, $content, forVisitors: $edit === null);

        return View::make('site.page', [
            'page' => $data->page($type, $content),
            'edit' => $edit,
        ])->render();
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

            return View::make('sections.hero', [
                'section' => PageData::loadFields($fields, $hero, forVisitors: false)->resolve($fields, $hero),
                'path' => 'hero',
                'edit' => $edit,
            ])->render();
        }

        foreach (is_array($content['sections'] ?? null) ? $content['sections'] : [] as $section) {
            if (is_array($section) && ($section['id'] ?? null) === $key && is_string($section['type'] ?? null)
                && Sections::has($section['type']) && View::exists(self::view($section['type']))) {
                $fields = Sections::get($section['type'])->all();

                // @phpstan-ignore argument.type (View::exists() above checked the template)
                return View::make(self::view($section['type']), [
                    'section' => PageData::loadFields($fields, $section, forVisitors: false)->resolve($fields, $section),
                    'path' => 'sections.'.$key,
                    'edit' => $edit,
                ])->render();
            }
        }

        return null;
    }
}
