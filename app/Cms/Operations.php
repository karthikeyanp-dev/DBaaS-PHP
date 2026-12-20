<?php

namespace App\Cms;

use App\Cms\Fields\GroupField;
use App\Cms\Fields\LinkField;
use App\Cms\Fields\ListField;
use App\Cms\Fields\PictureField;
use App\Cms\Fields\SectionField;
use App\Cms\Fields\SectionsField;
use App\Cms\Fields\ToggleField;
use Closure;

/**
 * Every change in the editor is one of four small operations (BUILD-PLAN.md, architecture 3). They name things by
 * their ids, never by position, so two people on one page keep each other's changes:
 *
 *     { type: set,    path: [...], value, from }   `from` is what the person saw before
 *     { type: insert, path: [...], item, after }   `after` is the id of the item in front of it; null is first
 *     { type: move,   path: [...], id, after }
 *     { type: remove, path: [...], item }          the whole item as the person saw it
 *
 * A path names fields, and list items by their id: ['sections', '01J…', 'cards', '01J…', 'title']. Applying an
 * operation gives the operation that takes it back (for undo), or a problem:
 *
 *     changed  somebody else changed the same thing: `current` is what it is now, and nothing is overwritten;
 *     gone     the card or section it is about is not there any more;
 *     refused  the definition does not allow it: `message` says why, in words the person understands.
 *
 * Doing the same operation twice changes nothing the second time. Removing what somebody else removed already is no
 * problem either: what the person wanted is what happened.
 */
final class Operations
{
    /** Parts of a link or a picture that an operation may change on their own, such as the words of a button. */
    private const array PARTS = [
        'link' => ['to', 'label', 'style', 'arrow', 'newTab'],
        'picture' => ['file', 'alt', 'focalX', 'focalY'],
    ];

    /**
     * @param  Closure(list<string>): array<string, string>|null  $fileKinds  the kind of each given file of Pictures &
     *                                                                        files that exists (image, svg, pdf,
     *                                                                        video), by id; a file that is not there is
     *                                                                        left out. Without it files are not checked.
     */
    public function __construct(
        private readonly DocumentType $type,
        private readonly ?Closure $fileKinds = null,
    ) {}

    /**
     * The operation in its stored shape, or a message saying why it cannot be read.
     *
     * @return array<string, mixed>|string
     */
    public static function read(mixed $operation): array|string
    {
        if (! is_array($operation) || ! is_string($operation['type'] ?? null)) {
            return 'This change cannot be read.';
        }

        $path = $operation['path'] ?? null;
        if (! is_array($path) || ! array_is_list($path) || $path === [] || count($path) > 12) {
            return 'This change does not say where it goes.';
        }
        foreach ($path as $part) {
            if (! is_string($part) || preg_match('/^[A-Za-z0-9]{1,60}$/', $part) !== 1) {
                return 'This change does not say where it goes.';
            }
        }

        $keys = match ($operation['type']) {
            'set' => ['type', 'path', 'value', 'from'],
            'insert' => ['type', 'path', 'item', 'after'],
            'move' => ['type', 'path', 'id', 'after'],
            'remove' => ['type', 'path', 'item'],
            default => null,
        };
        if ($keys === null || array_diff(array_keys($operation), $keys) !== [] || array_diff($keys, array_keys($operation)) !== []) {
            return 'This change cannot be read.';
        }

        $after = $operation['after'] ?? null;
        if (in_array($operation['type'], ['insert', 'move'], true) && $after !== null && ! Ids::isValid($after)) {
            return 'This change cannot be read.';
        }
        if (in_array($operation['type'], ['insert', 'remove'], true)
            && (! is_array($operation['item']) || ! Ids::isValid($operation['item']['id'] ?? null))) {
            return 'This change cannot be read.';
        }
        if ($operation['type'] === 'move' && ! Ids::isValid($operation['id'])) {
            return 'This change cannot be read.';
        }

        return ['type' => $operation['type'], ...array_intersect_key($operation, array_flip($keys))];
    }

    /**
     * Applies operations one after the other. One that cannot be applied is left out and reported; the others still
     * count.
     *
     * @param  array<array-key, mixed>  $content
     * @param  list<array<string, mixed>>  $operations  as read() gives them
     * @return array{content: array<array-key, mixed>, conflicts: list<array{operation: array<string, mixed>, problem: array<string, mixed>}>, inverses: list<array<string, mixed>>}
     */
    public function applyAll(array $content, array $operations): array
    {
        $conflicts = [];
        $inverses = [];

        foreach ($operations as $operation) {
            $applied = $this->apply($content, $operation);

            if ($applied->problem !== null) {
                $conflicts[] = ['operation' => $operation, 'problem' => $applied->problem];
            } else {
                $content = $applied->content;
                if ($applied->inverse !== null) {
                    $inverses[] = $applied->inverse;
                }
            }
        }

        return ['content' => $content, 'conflicts' => $conflicts, 'inverses' => $inverses];
    }

    /**
     * @param  array<array-key, mixed>  $content
     * @param  array<string, mixed>  $operation  as read() gives it
     */
    public function apply(array $content, array $operation): Applied
    {
        /** @var list<string> $path */
        $path = $operation['path'];
        $inverse = null;

        try {
            $changed = $this->walk($this->type->all(), $content, $path, function (?Field $field, mixed $current) use ($operation, $path, &$inverse): mixed {
                return match ($operation['type']) {
                    'set' => $this->set($field, $current, $operation, $path, $inverse),
                    'insert' => $this->insert($field, $current, $operation, $path, $inverse),
                    'move' => $this->move($field, $current, $operation, $path, $inverse),
                    default => $this->remove($field, $current, $operation, $path, $inverse),
                };
            });
        } catch (OperationProblem $problem) {
            return Applied::problem($problem->toArray());
        }

        if ($inverse === null) {
            return new Applied($content, null);
        }

        // The draft always passes the save check, so whatever it finds now comes from this operation.
        $before = $this->problems($content);
        foreach ($this->problems($changed) as $key => $message) {
            if (! isset($before[$key])) {
                return Applied::problem(['reason' => 'refused', 'message' => $message]);
            }
        }

        if (($message = $this->newFileProblem($content, $changed)) !== null) {
            return Applied::problem(['reason' => 'refused', 'message' => $message]);
        }

        return new Applied($changed, $inverse);
    }

    /**
     * @param  array<string, mixed>  $operation
     * @param  list<string>  $path
     * @param  array<string, mixed>|null  $inverse
     */
    private function set(?Field $field, mixed $current, array $operation, array $path, ?array &$inverse): mixed
    {
        if ($field instanceof ListField || $field instanceof SectionsField || $field instanceof GroupField || $field instanceof SectionField) {
            throw OperationProblem::refused('This cannot be replaced at once.');
        }

        $toggle = $field instanceof ToggleField;
        $value = self::normal($operation['value'], $toggle);
        $from = self::normal($operation['from'], $toggle);
        $current = self::normal($current, $toggle);

        if (JsonContent::same($current, $value)) {
            return $current;
        }
        if (! JsonContent::same($current, $from)) {
            throw OperationProblem::changed($current);
        }

        $inverse = ['type' => 'set', 'path' => $path, 'value' => $from, 'from' => $value];

        return $value;
    }

    /**
     * @param  array<string, mixed>  $operation
     * @param  list<string>  $path
     * @param  array<string, mixed>|null  $inverse
     * @return list<mixed>
     */
    private function insert(?Field $field, mixed $current, array $operation, array $path, ?array &$inverse): array
    {
        $items = $this->items($field, $current);
        /** @var array<string, mixed> $item */
        $item = $operation['item'];

        if ($this->find($items, $item['id']) !== null) {
            return $items;
        }
        if ($field instanceof SectionsField && ! Sections::has(is_string($item['type'] ?? null) ? $item['type'] : '')) {
            throw OperationProblem::refused('This kind of section does not exist.');
        }

        $inverse = ['type' => 'remove', 'path' => $path, 'item' => $item];

        return self::place($items, $item, $operation['after']);
    }

    /**
     * @param  array<string, mixed>  $operation
     * @param  list<string>  $path
     * @param  array<string, mixed>|null  $inverse
     * @return list<mixed>
     */
    private function move(?Field $field, mixed $current, array $operation, array $path, ?array &$inverse): array
    {
        $items = $this->items($field, $current);
        $id = $operation['id'];
        $item = $this->find($items, $id) ?? throw OperationProblem::gone();
        $previous = self::before($items, $id);

        if ($previous === $operation['after'] || $id === $operation['after']) {
            return $items;
        }

        $inverse = ['type' => 'move', 'path' => $path, 'id' => $id, 'after' => $previous];
        $rest = array_values(array_filter($items, fn (mixed $each) => ! is_array($each) || ($each['id'] ?? null) !== $id));

        return self::place($rest, $item, $operation['after']);
    }

    /**
     * @param  array<string, mixed>  $operation
     * @param  list<string>  $path
     * @param  array<string, mixed>|null  $inverse
     * @return list<mixed>
     */
    private function remove(?Field $field, mixed $current, array $operation, array $path, ?array &$inverse): array
    {
        $items = $this->items($field, $current);
        /** @var array<string, mixed> $seen */
        $seen = $operation['item'];
        $item = $this->find($items, $seen['id']);

        if ($item === null) {
            return $items;
        }
        if (! JsonContent::same($item, $seen)) {
            throw OperationProblem::changed($item);
        }

        $inverse = ['type' => 'insert', 'path' => $path, 'item' => $item, 'after' => self::before($items, $seen['id'])];

        return array_values(array_filter($items, fn (mixed $each) => ! is_array($each) || ($each['id'] ?? null) !== $seen['id']));
    }

    /**
     * Walks the path through the definition and the content and replaces the value at its end with what $edit gives.
     * Throws "gone" when the place is not there (any more).
     *
     * @param  array<string, Field>  $fields
     * @param  array<array-key, mixed>  $values
     * @param  list<string>  $path
     * @param  Closure(?Field, mixed): mixed  $edit
     * @return array<array-key, mixed>
     */
    private function walk(array $fields, array $values, array $path, Closure $edit): array
    {
        $name = array_shift($path);
        $field = $fields[$name] ?? throw OperationProblem::gone();
        $current = $values[$name] ?? null;

        $new = match (true) {
            $path === [] => $edit($field, $current),
            $field instanceof GroupField => $this->walk($field->fields, is_array($current) ? $current : [], $path, $edit),
            $field instanceof SectionField => $this->walk($field->fields(), is_array($current) ? $current : [], $path, $edit),
            $field instanceof ListField => $this->inItem($current, $path, fn (array $item) => [...$field->itemFields(), 'hidden' => Field::toggle('Hidden')], $edit),
            $field instanceof SectionsField => $this->inItem($current, $path, function (array $item): array {
                $type = is_string($item['type'] ?? null) && Sections::has($item['type']) ? $item['type'] : throw OperationProblem::gone();

                return [...Sections::get($type)->all(), 'hidden' => Field::toggle('Hidden')];
            }, $edit),
            $field instanceof LinkField => $this->inParts('link', $current, $path, $edit),
            $field instanceof PictureField => $this->inParts('picture', $current, $path, $edit),
            default => throw OperationProblem::gone(),
        };

        // Nothing empty is stored: a field that is emptied is left out.
        if ($new === null || $new === '') {
            unset($values[$name]);
        } else {
            $values[$name] = $new;
        }

        return $values;
    }

    /**
     * @param  list<string>  $path  starts with the id of the item
     * @param  Closure(array<array-key, mixed>): array<string, Field>  $fieldsOf
     * @param  Closure(?Field, mixed): mixed  $edit
     * @return list<mixed>
     */
    private function inItem(mixed $items, array $path, Closure $fieldsOf, Closure $edit): array
    {
        $id = array_shift($path);

        // A path that stops at an item names no field.
        if (! is_array($items) || ! array_is_list($items) || $path === []) {
            throw OperationProblem::gone();
        }

        foreach ($items as $position => $item) {
            if (is_array($item) && ($item['id'] ?? null) === $id) {
                $items[$position] = $this->walk($fieldsOf($item), $item, $path, $edit);

                return $items;
            }
        }

        throw OperationProblem::gone();
    }

    /**
     * @param  list<string>  $path
     * @param  Closure(?Field, mixed): mixed  $edit
     * @return array<array-key, mixed>|null
     */
    private function inParts(string $kind, mixed $current, array $path, Closure $edit): ?array
    {
        if (count($path) !== 1 || ! in_array($path[0], self::PARTS[$kind], true)) {
            throw OperationProblem::gone();
        }

        $value = is_array($current) ? $current : [];
        $part = $edit(null, $value[$path[0]] ?? null);

        if ($part === null || $part === '') {
            unset($value[$path[0]]);
        } else {
            $value[$path[0]] = $part;
        }

        return $value === [] ? null : $value;
    }

    /** @return list<mixed> */
    private function items(?Field $field, mixed $current): array
    {
        if (! $field instanceof ListField && ! $field instanceof SectionsField) {
            throw OperationProblem::refused('This is not a list.');
        }

        return is_array($current) && array_is_list($current) ? $current : [];
    }

    /**
     * @param  list<mixed>  $items
     * @return array<array-key, mixed>|null
     */
    private function find(array $items, mixed $id): ?array
    {
        foreach ($items as $item) {
            if (is_array($item) && ($item['id'] ?? null) === $id) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Puts the item behind the one with the id $after; null puts it first, and an $after that is gone puts it last.
     *
     * @param  list<mixed>  $items
     * @return list<mixed>
     */
    private static function place(array $items, mixed $item, mixed $after): array
    {
        if ($after === null) {
            return [$item, ...$items];
        }

        foreach ($items as $position => $each) {
            if (is_array($each) && ($each['id'] ?? null) === $after) {
                return [...array_slice($items, 0, $position + 1), $item, ...array_slice($items, $position + 1)];
            }
        }

        return [...$items, $item];
    }

    /** @param  list<mixed>  $items */
    private static function before(array $items, mixed $id): ?string
    {
        $previous = null;
        foreach ($items as $item) {
            if (is_array($item) && ($item['id'] ?? null) === $id) {
                return $previous;
            }
            $previous = is_array($item) && is_string($item['id'] ?? null) ? $item['id'] : null;
        }

        return null;
    }

    /**
     * An empty text counts as nothing, and so does "no" for a yes-or-no field such as "hidden", so "nothing there" and
     * "empty" are the same to `from`.
     */
    private static function normal(mixed $value, bool $toggle = false): mixed
    {
        return $value === '' || ($toggle && $value === false) ? null : $value;
    }

    /**
     * A picture or file must be in Pictures & files, and of a kind its place takes. Looked at once the change is made, for
     * the references the change brought in, wherever it is: the whole picture, only its file, a link's target, or a card
     * with a picture that is inserted. That way every way of making a change is judged the same. What the draft already
     * held is left alone, so an old bad reference does not stop somebody from editing the words beside it (Publish does
     * not let it go live). One lookup, and none when no reference is new.
     *
     * @param  array<array-key, mixed>  $before
     * @param  array<array-key, mixed>  $after
     */
    private function newFileProblem(array $before, array $after): ?string
    {
        if ($this->fileKinds === null) {
            return null;
        }

        $held = [];
        foreach (FileReferences::in($this->type, $before) as $reference) {
            $held[$reference['path'].' '.$reference['id']] = true;
        }

        $brought = array_values(array_filter(
            FileReferences::in($this->type, $after),
            fn (array $reference): bool => ! isset($held[$reference['path'].' '.$reference['id']]),
        ));

        return FileReferences::problems($brought, $this->fileKinds)[0]->message ?? null;
    }

    /**
     * @param  array<array-key, mixed>  $content
     * @return array<string, string> "path: message" => message
     */
    private function problems(array $content): array
    {
        $problems = [];
        foreach ($this->type->check($content, Check::Save) as $problem) {
            $problems["{$problem->path}: {$problem->message}"] = $problem->message;
        }

        return $problems;
    }
}
