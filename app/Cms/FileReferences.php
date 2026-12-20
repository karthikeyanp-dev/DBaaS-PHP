<?php

namespace App\Cms;

use App\Cms\Fields\FileField;
use App\Cms\Fields\GroupField;
use App\Cms\Fields\LinkField;
use App\Cms\Fields\ListField;
use App\Cms\Fields\LongTextField;
use App\Cms\Fields\PictureField;
use App\Cms\Fields\SectionField;
use App\Cms\Fields\SectionsField;
use App\Models\Media;
use Closure;

/**
 * The files of Pictures & files that a document points at, wherever they are: a picture, a file field, or a link that goes
 * to a file, also inside long text. The shape check cannot tell whether such a file exists or is of a kind the place takes, because that needs the
 * database, so this is the one place that does, for both ways a draft is judged:
 *
 * - Operations: after each change, the references that change added are checked, however the change was made (the whole
 *   picture, only its file, or a card that carries one), so a nested edit cannot slip past what the whole value would refuse;
 * - GoLive: at Publish, every reference of the draft is checked, so a bad one that is already in a draft cannot go live and
 *   make a picture disappear from the page.
 *
 * Paths are the ones the other problems use ("hero.image.file", "sections.<id>.cards.<id>.link.to").
 *
 * @phpstan-type Reference array{path: string, id: string, accepts: list<string>, message: string}
 */
final class FileReferences
{
    private const string PICTURE = 'Choose a picture of Pictures & files.';

    private const string FILE = 'Choose a file of Pictures & files that fits here.';

    /** What a link to a file may go to: any file. */
    private const array LINKABLE = ['image', 'svg', 'pdf', 'video'];

    /**
     * Every file a document points at.
     *
     * @param  array<array-key, mixed>  $content
     * @return list<Reference>
     */
    public static function in(DocumentType $type, array $content): array
    {
        return self::walk($type->all(), $content, '');
    }

    /**
     * What is wrong with these references: the file is not in Pictures & files, or is a kind this place does not take.
     * One lookup however many there are.
     *
     * @param  list<Reference>  $references
     * @param  Closure(list<string>): array<string, string>  $kinds  the kind (image, svg, pdf, video) of each of the
     *                                                               given file ids that exists, by id
     * @return list<Problem>
     */
    public static function problems(array $references, Closure $kinds): array
    {
        if ($references === []) {
            return [];
        }

        $known = $kinds(array_values(array_unique(array_column($references, 'id'))));
        $problems = [];

        foreach ($references as $reference) {
            if (! in_array($known[$reference['id']] ?? null, $reference['accepts'], true)) {
                $problems[] = new Problem($reference['path'], $reference['message']);
            }
        }

        return $problems;
    }

    /**
     * The kind of each file that exists, by id, from the database.
     *
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    public static function kindsOf(array $ids): array
    {
        /** @var array<string, string> */
        return Media::query()->whereKey($ids)->pluck('kind', 'id')->all();
    }

    /**
     * @param  array<string, Field>  $fields
     * @param  array<array-key, mixed>  $values
     * @return list<Reference>
     */
    private static function walk(array $fields, array $values, string $path): array
    {
        $found = [];

        foreach ($fields as $name => $field) {
            if (! array_key_exists($name, $values)) {
                continue;
            }

            $value = $values[$name];
            $at = Path::join($path, $name);

            $found = [...$found, ...match (true) {
                $field instanceof GroupField => is_array($value) ? self::walk($field->fields, $value, $at) : [],
                $field instanceof SectionField => is_array($value) ? self::walk($field->fields(), $value, $at) : [],
                $field instanceof ListField => self::inItems($value, $at, fn (array $item): array => $field->itemFields()),
                $field instanceof SectionsField => self::inItems($value, $at, fn (array $item): array => is_string($item['type'] ?? null) && Sections::has($item['type'])
                    ? Sections::get($item['type'])->all()
                    : []),
                $field instanceof PictureField => self::one(is_array($value) ? ($value['file'] ?? null) : null, Path::join($at, 'file'), ['image'], self::PICTURE),
                $field instanceof FileField => self::one($value, $at, $field->acceptedKinds(), self::FILE),
                $field instanceof LinkField => self::one(is_array($value) && is_array($value['to'] ?? null) ? ($value['to']['file'] ?? null) : null, Path::join($at, 'to'), self::LINKABLE, self::FILE),
                $field instanceof LongTextField => self::inLongText($value, $at),
                default => [],
            }];
        }

        return $found;
    }

    /**
     * @param  Closure(array<array-key, mixed>): array<string, Field>  $fieldsOf
     * @return list<Reference>
     */
    private static function inItems(mixed $items, string $path, Closure $fieldsOf): array
    {
        if (! is_array($items) || ! array_is_list($items)) {
            return [];
        }

        $found = [];

        foreach ($items as $item) {
            if (is_array($item) && Ids::isValid($item['id'] ?? null)) {
                $found = [...$found, ...self::walk($fieldsOf($item), $item, Path::join($path, (string) $item['id']))];
            }
        }

        return $found;
    }

    /**
     * The links to files inside long text (App\Cms\RichText). Its blocks have no ids, so the path is the field's.
     *
     * @return list<Reference>
     */
    private static function inLongText(mixed $blocks, string $path): array
    {
        $found = [];

        foreach (is_array($blocks) ? $blocks : [] as $block) {
            if (! is_array($block)) {
                continue;
            }
            foreach (($block['type'] ?? null) === 'list' ? (array) ($block['items'] ?? []) : [$block['content'] ?? []] as $content) {
                foreach (is_array($content) ? $content : [] as $inline) {
                    if (is_array($inline) && is_array($inline['link'] ?? null)) {
                        $found = [...$found, ...self::one($inline['link']['file'] ?? null, $path, self::LINKABLE, self::FILE)];
                    }
                }
            }
        }

        return $found;
    }

    /**
     * @param  list<string>  $accepts
     * @return list<Reference>
     */
    private static function one(mixed $id, string $path, array $accepts, string $message): array
    {
        return is_string($id) && Ids::isValid($id)
            ? [['path' => $path, 'id' => $id, 'accepts' => $accepts, 'message' => $message]]
            : [];
    }
}
