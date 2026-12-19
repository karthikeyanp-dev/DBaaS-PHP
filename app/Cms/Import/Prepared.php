<?php

namespace App\Cms\Import;

use App\Cms\Documents;
use App\Cms\Sections;
use Closure;
use InvalidArgumentException;

/**
 * Turns prepared content (content/site-content.json, format in content/README.md) into content as the CMS stores it,
 * with the renames at the top of docs/content-model.md. `$media` becomes a file id, `$ref` a document id; both are
 * looked up by the caller, so this class needs no database. Phase 2's proof content uses it for three kinds of section;
 * the content import of Phase 3 grows from it.
 *
 * A `$ref` that cannot be found becomes no link at all: a link to a document that is not there is left out anyway.
 */
final class Prepared
{
    /**
     * @param  Closure(string): ?string  $media  a path under assets/ to the id of its file in Pictures & files
     * @param  Closure(string): ?string  $document  "page/contact" to the id of that document
     */
    public function __construct(
        private readonly Closure $media,
        private readonly Closure $document,
    ) {}

    /**
     * A page: its name, its top, the sections of the given kinds (others are left out until their template exists) and
     * what search engines show.
     *
     * @param  array<string, mixed>  $page
     * @param  list<string>|null  $types  the kinds of section to keep; null keeps every kind that has a definition
     * @return array<string, mixed>
     */
    public function page(array $page, ?array $types = null): array
    {
        $sections = [];
        foreach ((array) ($page['sections'] ?? []) as $section) {
            if (! is_array($section) || ! is_string($section['type'] ?? null)) {
                continue;
            }
            if (($types === null && Sections::has($section['type'])) || in_array($section['type'], $types ?? [], true)) {
                $sections[] = $this->section($section);
            }
        }

        $seo = is_array($page['seo'] ?? null) ? $page['seo'] : [];

        return Documents::get('page')->create(array_filter([
            'title' => $page['title'] ?? null,
            'hero' => is_array($page['hero'] ?? null) ? $this->hero($page['hero']) : null,
            'sections' => $sections,
            'seo' => array_filter([
                'title' => $seo['title'] ?? null,
                'description' => $seo['description'] ?? null,
                'image' => $this->picture($seo['image'] ?? null),
            ], fn (mixed $value) => $value !== null),
        ], fn (mixed $value) => $value !== null));
    }

    /**
     * @param  array<string, mixed>  $hero
     * @return array<string, mixed>
     */
    public function hero(array $hero): array
    {
        $aside = is_array($hero['aside'] ?? null) ? $hero['aside'] : [];
        unset($hero['aside']);

        $hero['buttons'] = $this->buttons($hero['buttons'] ?? []);
        $hero['beside'] = is_string($aside['type'] ?? null) ? $aside['type'] : 'none';

        foreach (['image', 'poster'] as $name) {
            if (($picture = $this->picture($aside[$name] ?? null)) !== null) {
                $hero[$name] = $picture;
            }
        }
        if (($video = $this->file($aside['video'] ?? null)) !== null) {
            $hero['video'] = $video;
        }
        if (is_array($aside['stats'] ?? null)) {
            $hero['stats'] = $aside['stats'];
        }
        if (is_array($aside['contactCards'] ?? null)) {
            $hero['contactCards'] = $aside['contactCards'];
        }

        return $this->withoutEmpty($hero);
    }

    /**
     * One section of a kind that has a definition.
     *
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    public function section(array $section): array
    {
        $type = $section['type'] ?? null;
        if (! is_string($type) || ! Sections::has($type)) {
            throw new InvalidArgumentException('There is no section of the kind '.json_encode($type).' yet.');
        }

        $section = match ($type) {
            'cardsGrid' => $this->cardsGrid($section),
            'cta' => $this->cta($section),
            default => $section,
        };

        $values = $this->withoutEmpty($section);
        unset($values['type']);

        return Sections::get($type)->create($values);
    }

    /**
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function cardsGrid(array $section): array
    {
        $section['cards'] = array_map(function (mixed $card): mixed {
            if (is_array($card) && is_array($card['link'] ?? null)) {
                $link = $this->link($card['link']);
                unset($link['style']);
                $card['link'] = $link;
            }

            return $card;
        }, (array) ($section['cards'] ?? []));

        return $section;
    }

    /**
     * The download and the flipbook of the company profile panel become two ordinary buttons.
     *
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function cta(array $section): array
    {
        $buttons = (array) ($section['buttons'] ?? []);

        if (($file = $this->file($section['file'] ?? null)) !== null) {
            $buttons[] = ['to' => ['file' => $file], 'label' => $section['fileLabel'] ?? 'Download', 'style' => 'primary'];
        }
        if (is_string($section['flipbookUrl'] ?? null) && $section['flipbookUrl'] !== '') {
            $buttons[] = ['to' => $section['flipbookUrl'], 'label' => $section['flipbookLabel'] ?? 'View flipbook', 'style' => 'outline', 'newTab' => true];
        }

        $section['buttons'] = $this->buttons($buttons);
        if (($image = $this->picture($section['image'] ?? null)) !== null) {
            $section['image'] = $image;
        } else {
            unset($section['image']);
        }
        unset($section['file'], $section['fileLabel'], $section['flipbookUrl'], $section['flipbookLabel']);

        return $section;
    }

    /**
     * Buttons are items of their own, each with its link, so that they can be moved and hidden.
     *
     * @return list<array{link: array<string, mixed>}>
     */
    private function buttons(mixed $buttons): array
    {
        $items = [];
        foreach (is_array($buttons) ? $buttons : [] as $button) {
            if (is_array($button)) {
                $items[] = ['link' => $this->link($button)];
            }
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $link
     * @return array<string, mixed>
     */
    public function link(array $link): array
    {
        $to = $link['to'] ?? null;
        if (is_array($to) && is_string($to['$ref'] ?? null)) {
            $id = ($this->document)($to['$ref']);
            $to = $id === null ? null : ['document' => $id];
        } elseif (is_array($to) && isset($to['$media'])) {
            $id = $this->file($to);
            $to = $id === null ? null : ['file' => $id];
        }

        // Buttons find their colours on dark backgrounds themselves (docs/decisions.md, "Design").
        $style = ($link['style'] ?? null) === 'on-dark' ? 'outline' : ($link['style'] ?? null);

        return array_filter([
            'to' => $to,
            'label' => $link['label'] ?? null,
            'style' => $style,
            'arrow' => ($link['arrow'] ?? false) === true ? true : null,
            'newTab' => ($link['newTab'] ?? false) === true ? true : null,
        ], fn (mixed $value) => $value !== null);
    }

    /** @return array{file: string}|null */
    private function picture(mixed $value): ?array
    {
        $id = $this->file($value);

        return $id === null ? null : ['file' => $id];
    }

    private function file(mixed $value): ?string
    {
        return is_array($value) && is_string($value['$media'] ?? null) ? ($this->media)($value['$media']) : null;
    }

    /**
     * Empty fields are left out of the prepared content already; this also drops empty strings and lists that the
     * renames leave behind.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function withoutEmpty(array $values): array
    {
        return array_filter($values, fn (mixed $value) => $value !== null && $value !== '' && $value !== []);
    }
}
