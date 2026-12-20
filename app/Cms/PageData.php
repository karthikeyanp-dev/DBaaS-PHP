<?php

namespace App\Cms;

use App\Cms\Fields\FileField;
use App\Cms\Fields\GroupField;
use App\Cms\Fields\LinkField;
use App\Cms\Fields\ListField;
use App\Cms\Fields\PictureField;
use App\Cms\Fields\SectionField;
use App\Cms\Fields\SectionsField;
use App\Media\PictureData;
use App\Models\Document;
use App\Models\Media;
use Closure;

/**
 * Loads what a page needs before it is drawn, so templates stay pure (CLAUDE.md, "Templates are pure"): every file and
 * every page it links to, in one query each. Then it gives the content to the templates as plain arrays, with the
 * pictures, files and links worked out and every id kept, so the editor can still name each part:
 *
 *     picture { file, alt, focalX, focalY }    => what <x-cms.picture> needs (App\Media\PictureData), or null
 *     file    "01J…"                           => { url, mime, alt }, or null
 *     link    { to, label, style, arrow, … }   => { href, label, style, arrow, newTab, file }; href is null when the
 *                                                 page or file it goes to is not there (for visitors: not live)
 *
 * The services, certificates, logos, vacancies and site settings come in Phase 3, the same way.
 *
 * @phpstan-type FileData array{url: string, mime: string, alt: string, kind: string}
 * @phpstan-type LinkData array{href: ?string, label: string, style: string, arrow: bool, newTab: bool, file: ?string}
 */
final class PageData
{
    /**
     * @param  array<string, Media>  $media
     * @param  array<string, string>  $addresses  document id => address
     */
    private function __construct(
        private readonly array $media,
        private readonly array $addresses,
    ) {}

    /**
     * @param  array<array-key, mixed>  $content
     * @param  bool  $forVisitors  links go only to live pages; in the editor they also go to drafts
     */
    public static function load(DocumentType $type, array $content, bool $forVisitors = true): self
    {
        return self::loadFields($type->all(), $content, $forVisitors);
    }

    /**
     * @param  array<string, Field>  $fields
     * @param  array<array-key, mixed>  $values
     */
    public static function loadFields(array $fields, array $values, bool $forVisitors = true): self
    {
        $files = [];
        $documents = [];

        self::map($fields, $values, function (Field $field, mixed $value) use (&$files, &$documents): mixed {
            $target = match (true) {
                $field instanceof PictureField => is_array($value) ? ['file' => $value['file'] ?? null] : null,
                $field instanceof FileField => ['file' => $value],
                $field instanceof LinkField => is_array($value) && is_array($value['to'] ?? null) ? $value['to'] : null,
                default => null,
            };

            $file = is_array($target) ? ($target['file'] ?? null) : null;
            $document = is_array($target) ? ($target['document'] ?? null) : null;
            if (is_string($file) && Ids::isValid($file)) {
                $files[] = $file;
            }
            if (is_string($document) && Ids::isValid($document)) {
                $documents[] = $document;
            }

            return $value;
        });

        $media = $files === [] ? [] : Media::query()->with('current')->whereKey(array_unique($files))->get()->keyBy('id')->all();
        foreach ($media as $file) {
            // A version asks its file what kind it is; it already has it.
            $file->current?->setRelation('media', $file);
        }

        $addresses = [];
        if ($documents !== []) {
            $query = Document::query()->whereKey(array_unique($documents));
            $query = $forVisitors ? $query->live() : $query->whereNull('deleted_at');

            foreach ($query->get(['id', 'live_slug', 'draft_slug']) as $document) {
                $address = Document::address($forVisitors ? $document->live_slug : ($document->live_slug ?? $document->draft_slug));
                if ($address !== null) {
                    $addresses[$document->id] = $address;
                }
            }
        }

        /** @var array<string, Media> $media */
        return new self($media, $addresses);
    }

    /**
     * The content of a document as the templates get it.
     *
     * @param  array<array-key, mixed>  $content
     * @return array<array-key, mixed>
     */
    public function page(DocumentType $type, array $content): array
    {
        return $this->resolve($type->all(), $content);
    }

    /**
     * @param  array<string, Field>  $fields
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public function resolve(array $fields, array $values): array
    {
        return self::map($fields, $values, fn (Field $field, mixed $value): mixed => match (true) {
            $field instanceof PictureField => $this->picture($value),
            $field instanceof FileField => $this->file($value),
            $field instanceof LinkField => $this->link($value),
            default => $value,
        });
    }

    /** @return array<string, mixed>|null */
    private function picture(mixed $value): ?array
    {
        if (! is_array($value) || ! is_string($value['file'] ?? null) || ! isset($this->media[$value['file']])) {
            return null;
        }

        return PictureData::of(
            $this->media[$value['file']],
            is_string($value['alt'] ?? null) && $value['alt'] !== '' ? $value['alt'] : null,
            is_int($value['focalX'] ?? null) ? $value['focalX'] : null,
            is_int($value['focalY'] ?? null) ? $value['focalY'] : null,
        );
    }

    /** @return FileData|null */
    private function file(mixed $id): ?array
    {
        $media = is_string($id) ? ($this->media[$id] ?? null) : null;
        $version = $media?->current;

        if ($media === null || $version === null) {
            return null;
        }

        return ['url' => $version->url(), 'mime' => $version->mime_type, 'alt' => $media->alt, 'kind' => $media->kind];
    }

    /** @return LinkData|null */
    private function link(mixed $value): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        $to = $value['to'] ?? null;
        $file = is_array($to) && is_string($to['file'] ?? null) ? $this->file($to['file']) : null;
        $href = match (true) {
            is_string($to) && $to !== '' => $to,
            is_array($to) && is_string($to['document'] ?? null) => $this->addresses[$to['document']] ?? null,
            default => $file['url'] ?? null,
        };

        return [
            'href' => $href,
            'label' => is_string($value['label'] ?? null) ? $value['label'] : '',
            'style' => is_string($value['style'] ?? null) ? $value['style'] : 'primary',
            'arrow' => ($value['arrow'] ?? false) === true,
            'newTab' => ($value['newTab'] ?? false) === true,
            'file' => $file['kind'] ?? null,
        ];
    }

    /**
     * Walks the content along its definition and replaces each value that is not a group or a list with what $leaf
     * gives. Values the definition does not know, such as ids, stay as they are.
     *
     * @param  array<string, Field>  $fields
     * @param  array<array-key, mixed>  $values
     * @param  Closure(Field, mixed): mixed  $leaf
     * @return array<array-key, mixed>
     */
    private static function map(array $fields, array $values, Closure $leaf): array
    {
        foreach ($fields as $name => $field) {
            if (! array_key_exists($name, $values)) {
                continue;
            }

            $value = $values[$name];
            $values[$name] = match (true) {
                $field instanceof GroupField => is_array($value) ? self::map($field->fields, $value, $leaf) : $value,
                $field instanceof SectionField => is_array($value) ? self::map($field->fields(), $value, $leaf) : $value,
                $field instanceof ListField => is_array($value) ? array_map(
                    fn (mixed $item): mixed => is_array($item) ? self::map($field->itemFields(), $item, $leaf) : $item,
                    $value,
                ) : $value,
                $field instanceof SectionsField => is_array($value) ? array_map(
                    fn (mixed $section): mixed => is_array($section) && is_string($section['type'] ?? null) && Sections::has($section['type'])
                        ? self::map(Sections::get($section['type'])->all(), $section, $leaf)
                        : $section,
                    $value,
                ) : $value,
                default => $leaf($field, $value),
            };
        }

        return $values;
    }
}
