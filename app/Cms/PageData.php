<?php

namespace App\Cms;

use App\Cms\Fields\FileField;
use App\Cms\Fields\GroupField;
use App\Cms\Fields\LinkField;
use App\Cms\Fields\ListField;
use App\Cms\Fields\LongTextField;
use App\Cms\Fields\PictureField;
use App\Cms\Fields\ReferenceField;
use App\Cms\Fields\ReferencesField;
use App\Cms\Fields\SectionField;
use App\Cms\Fields\SectionsField;
use App\Media\PictureData;
use App\Models\Certificate;
use App\Models\Document;
use App\Models\Entry;
use App\Models\Logo;
use App\Models\Media;
use App\Models\Vacancy;
use App\Support\UkDay;
use Closure;

/**
 * Loads what a page needs before it is drawn, so templates stay pure (CLAUDE.md, "Templates are pure"): every file,
 * every page it links to or shows a card of, every certificate and logo it shows and, for a job board, the open roles,
 * in one query each, for the page and the parts on every page (App\Cms\SiteParts) together. Then it gives the content
 * to the templates as plain arrays, with everything worked out and every id kept, so the editor can still name each part:
 *
 *     picture    { file, alt, focalX, focalY } => what <x-cms.picture> needs (App\Media\PictureData), or null
 *     file       "01J…"                        => { url, mime, alt, kind }, or null
 *     link       { to, label, style, arrow, … } => { href, label, style, arrow, newTab, file }; href is null when the
 *                                                  page or file it goes to is not there (for visitors: not live)
 *     long text  blocks                        => the same blocks, each link inside as { href, newTab, file, runs }
 *     reference  "01J…"                        => a page, service or policy as { id, kind, href, title, cardTitle,
 *                                                  cardSummary, icon, logo }, a certificate or logo as its content
 *                                                  with its picture; null when it is not shown
 *     references ["01J…", …]                   => the same for each, in their order, leaving out those not shown
 *
 * Visitors get what is live. The editor gets drafts of pages without a live version too, and links to them, so a choice
 * can be seen before it goes live; certificates, logos and roles are the ones visitors see.
 *
 * @phpstan-type FileData array{url: string, mime: string, alt: string, kind: string}
 * @phpstan-type LinkData array{href: ?string, label: string, style: string, arrow: bool, newTab: bool, file: ?string}
 * @phpstan-type Wanted array{files: array<string, true>, documents: array<string, true>, entries: array<string, array<string, true>>}
 */
final class PageData
{
    /** What a reference to a page, service or policy gives: what its cards and tiles show. */
    private const array CARD = ['title', 'cardTitle', 'cardSummary', 'icon', 'logo'];

    /** @var array<string, class-string<Entry>> the list entries a reference can choose */
    private const array ENTRIES = ['certificate' => Certificate::class, 'logo' => Logo::class];

    /**
     * @param  array<string, Media>  $media
     * @param  array<string, array{kind: string, href: ?string, content: array<array-key, mixed>}>  $documents
     * @param  array<string, Entry>  $entries
     * @param  list<Vacancy>  $vacancies
     */
    private function __construct(
        private readonly array $media,
        private readonly array $documents,
        private readonly array $entries,
        private readonly array $vacancies,
    ) {}

    /**
     * @param  array<array-key, mixed>  $content
     * @param  bool  $forVisitors  links go only to live pages; in the editor they also go to drafts
     */
    public static function load(DocumentType $type, array $content, bool $forVisitors = true): self
    {
        return self::loadParts([[$type->all(), $content]], $forVisitors);
    }

    /**
     * @param  array<string, Field>  $fields
     * @param  array<array-key, mixed>  $values
     */
    public static function loadFields(array $fields, array $values, bool $forVisitors = true): self
    {
        return self::loadParts([[$fields, $values]], $forVisitors);
    }

    /**
     * Everything several parts need, such as a page with its menu and footer, in one go.
     *
     * @param  list<array{0: array<string, Field>, 1: array<array-key, mixed>}>  $parts  definition and content of each
     * @param  bool  $withVacancies  the page has a job board: the roles open today, UK time, are loaded too
     */
    public static function loadParts(array $parts, bool $forVisitors = true, bool $withVacancies = false): self
    {
        /** @var Wanted $wanted */
        $wanted = ['files' => [], 'documents' => [], 'entries' => []];
        foreach ($parts as [$fields, $values]) {
            self::collect($fields, $values, $wanted);
        }

        // The roles first: their texts can link to pages and files.
        $vacancies = $withVacancies
            ? array_values(Vacancy::query()->openOn(UkDay::today())->orderBy('sort_order')->orderBy('id')->get()->all())
            : [];
        foreach ($vacancies as $vacancy) {
            self::collect(Vacancy::type()->all(), $vacancy->content(), $wanted);
        }

        $documents = [];
        if ($wanted['documents'] !== []) {
            $query = Document::query()->whereKey(array_keys($wanted['documents']));
            $query = $forVisitors ? $query->live() : $query->whereNull('deleted_at');

            foreach ($query->get(['id', 'kind', 'live_slug', 'draft_slug', 'published', 'draft']) as $document) {
                $content = $forVisitors ? ($document->published ?? []) : ($document->published ?? $document->draft);
                $documents[$document->id] = [
                    'kind' => $document->kind,
                    'href' => Document::address($forVisitors ? $document->live_slug : ($document->live_slug ?? $document->draft_slug)),
                    'content' => $content,
                ];
                if (Documents::has($document->kind)) {
                    self::collect(array_intersect_key($document->type()->all(), array_flip(self::CARD)), $content, $wanted);
                }
            }
        }

        $entries = [];
        foreach (self::ENTRIES as $kind => $model) {
            if (($wanted['entries'][$kind] ?? []) !== []) {
                foreach ($model::query()->shown()->whereKey(array_keys($wanted['entries'][$kind]))->get() as $entry) {
                    $entries[$entry->id] = $entry;
                    self::collect($model::type()->all(), $entry->content(), $wanted);
                }
            }
        }

        $media = $wanted['files'] === [] ? [] : Media::query()->with('current')->whereKey(array_keys($wanted['files']))->get()->keyBy('id')->all();
        foreach ($media as $file) {
            // A version asks its file what kind it is; it already has it.
            $file->current?->setRelation('media', $file);
        }

        /** @var array<string, Media> $media */
        return new self($media, $documents, $entries, $vacancies);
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
            $field instanceof LongTextField => $this->longText($value),
            $field instanceof ReferenceField => $this->reference($field->to, $value),
            $field instanceof ReferencesField => $this->references($field, $value),
            default => $value,
        });
    }

    /**
     * The roles open today, UK time, in their order, as the templates get them. Empty unless loaded with them.
     *
     * @return list<array<array-key, mixed>>
     */
    public function vacancies(): array
    {
        return array_map(fn (Vacancy $vacancy): array => [
            'key' => $vacancy->key,
            ...$this->resolve(Vacancy::type()->all(), $vacancy->content()),
        ], $this->vacancies);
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

        [$href, $file] = $this->target($value['to'] ?? null);

        return [
            'href' => $href,
            'label' => is_string($value['label'] ?? null) ? $value['label'] : '',
            'style' => is_string($value['style'] ?? null) ? $value['style'] : 'primary',
            'arrow' => ($value['arrow'] ?? false) === true,
            'newTab' => ($value['newTab'] ?? false) === true,
            'file' => $file,
        ];
    }

    /**
     * Where a link goes: its address (null when its page or file is not there) and the kind of file it opens.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function target(mixed $to): array
    {
        $file = is_array($to) && is_string($to['file'] ?? null) ? $this->file($to['file']) : null;

        return [match (true) {
            is_string($to) && $to !== '' => $to,
            is_array($to) && is_string($to['document'] ?? null) => $this->documents[$to['document']]['href'] ?? null,
            default => $file['url'] ?? null,
        }, $file['kind'] ?? null];
    }

    /**
     * Long text (App\Cms\RichText) with its links worked out. A link whose page is not there keeps its words.
     *
     * @return list<array<string, mixed>>
     */
    private function longText(mixed $blocks): array
    {
        $resolved = [];

        foreach (is_array($blocks) ? $blocks : [] as $block) {
            if (! is_array($block)) {
                continue;
            }
            if (($block['type'] ?? null) === 'list') {
                $block['items'] = array_map(fn (mixed $item): array => $this->inlines($item), is_array($block['items'] ?? null) ? $block['items'] : []);
            } else {
                $block['content'] = $this->inlines($block['content'] ?? []);
            }
            $resolved[] = $block;
        }

        return $resolved;
    }

    /** @return list<mixed> */
    private function inlines(mixed $content): array
    {
        return array_values(array_map(function (mixed $inline): mixed {
            if (! is_array($inline) || ! array_key_exists('link', $inline)) {
                return $inline;
            }
            [$href, $file] = $this->target($inline['link']);

            return [
                'href' => $href,
                'newTab' => ($inline['newTab'] ?? false) === true,
                'file' => $file,
                'runs' => is_array($inline['runs'] ?? null) ? array_values($inline['runs']) : [],
            ];
        }, is_array($content) ? $content : []));
    }

    /** @return array<array-key, mixed>|null */
    private function reference(string $to, mixed $id): ?array
    {
        if (! is_string($id)) {
            return null;
        }

        if (isset(self::ENTRIES[$to])) {
            $entry = $this->entries[$id] ?? null;

            return $entry !== null && $entry::KIND === $to
                ? ['id' => $id, ...$this->resolve($entry::type()->all(), $entry->content())]
                : null;
        }

        $document = $this->documents[$id] ?? null;
        if ($document === null || $document['kind'] !== $to || ! Documents::has($to)) {
            return null;
        }

        $card = array_intersect_key(Documents::get($to)->all(), array_flip(self::CARD));

        return [
            'id' => $id,
            'kind' => $to,
            'href' => $document['href'],
            ...array_fill_keys(self::CARD, null),
            ...array_intersect_key($this->resolve($card, $document['content']), $card),
        ];
    }

    /** @return list<array<array-key, mixed>> */
    private function references(ReferencesField $field, mixed $ids): array
    {
        $only = $field->kinds();
        $found = [];

        foreach (is_array($ids) ? $ids : [] as $id) {
            $reference = $this->reference($field->to, $id);
            if ($reference !== null && ($only === [] || in_array($reference['kind'] ?? null, $only, true))) {
                $found[] = $reference;
            }
        }

        return $found;
    }

    /**
     * Notes every file, document and list entry the content points at.
     *
     * @param  array<string, Field>  $fields
     * @param  array<array-key, mixed>  $values
     * @param  Wanted  $wanted
     */
    private static function collect(array $fields, array $values, array &$wanted): void
    {
        $target = function (mixed $to) use (&$wanted): void {
            foreach (['file' => 'files', 'document' => 'documents'] as $key => $list) {
                $id = is_array($to) ? ($to[$key] ?? null) : null;
                if (is_string($id) && Ids::isValid($id)) {
                    $wanted[$list][$id] = true;
                }
            }
        };
        $reference = function (string $to, mixed $id) use (&$wanted): void {
            if (! is_string($id) || ! Ids::isValid($id)) {
                return;
            }
            if (isset(self::ENTRIES[$to])) {
                $wanted['entries'][$to][$id] = true;
            } else {
                $wanted['documents'][$id] = true;
            }
        };

        self::map($fields, $values, function (Field $field, mixed $value) use ($target, $reference): mixed {
            match (true) {
                $field instanceof PictureField => $target(is_array($value) ? ['file' => $value['file'] ?? null] : null),
                $field instanceof FileField => $target(['file' => $value]),
                $field instanceof LinkField => $target(is_array($value) ? ($value['to'] ?? null) : null),
                $field instanceof LongTextField => RichText::eachLink($value, $target),
                $field instanceof ReferenceField => $reference($field->to, $value),
                $field instanceof ReferencesField => array_map(fn (mixed $id) => $reference($field->to, $id), is_array($value) ? $value : []),
                default => null,
            };

            return $value;
        });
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
