<?php

namespace App\Cms\Fields;

use App\Cms\Check;
use App\Cms\Field;
use App\Cms\Ids;
use App\Cms\Path;
use App\Cms\Problems;
use App\Cms\Shape;

/**
 * A list of items, each an object with its own `id` (a ULID) and the given fields. An item can be hidden: visitors do
 * not get it, and it does not count towards `min`, which is checked before publishing. `max` counts every item and is
 * checked on every save.
 */
class ListField extends Field
{
    /** @var array<string, Field> */
    protected array $item = [];

    protected int $min = 0;

    protected int $max = 100;

    /** What one item is called in the editor ("Card 2 of 4", "Move card 2"). */
    protected string $one = 'Item';

    /** @param  array<string, Field>  $fields */
    public function item(array $fields): static
    {
        $this->item = $fields;

        return $this;
    }

    public function one(string $name): static
    {
        $this->one = $name;

        return $this;
    }

    public function min(int $items): static
    {
        $this->min = $items;

        return $this;
    }

    public function max(int $items): static
    {
        $this->max = $items;

        return $this;
    }

    /** @return array<string, Field> */
    public function itemFields(): array
    {
        return $this->item;
    }

    public function kind(): string
    {
        return 'list';
    }

    public function isEmpty(mixed $value): bool
    {
        return $this->visible($value) === 0;
    }

    public function check(mixed $value, string $path, Problems $problems, Check $check): void
    {
        if (! is_array($value) || ! array_is_list($value)) {
            $problems->add($path, 'This must be a list.');

            return;
        }

        if (count($value) > $this->max) {
            $problems->add($path, "Use {$this->max} items at most.");
        }

        $seen = [];
        foreach ($value as $position => $item) {
            $id = is_array($item) ? ($item['id'] ?? null) : null;

            if (! Ids::isValid($id)) {
                $problems->add(Path::join($path, (string) $position), 'This item has no id.');

                continue;
            }
            if (isset($seen[$id])) {
                $problems->add(Path::join($path, $id), 'Two items have the same id.');

                continue;
            }
            $seen[$id] = true;

            $at = Path::join($path, $id);
            if (isset($item['hidden']) && ! is_bool($item['hidden'])) {
                $problems->add(Path::join($at, 'hidden'), 'This must be yes or no.');
            }

            // A hidden item may stay unfinished: visitors never get it.
            $hidden = ($item['hidden'] ?? false) === true;
            Shape::object($this->item, $item, $at, $problems, $hidden ? Check::Save : $check, ['id', 'hidden']);
        }

        if ($check === Check::Publish) {
            $this->checkCount($this->visible($value), $path, $problems);
        }
    }

    public function checkMissing(string $path, Problems $problems): void
    {
        $this->checkCount(0, $path, $problems);
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        $this->check($value, $path, $problems, Check::Save);
    }

    private function checkCount(int $visible, string $path, Problems $problems): void
    {
        $least = max($this->min, $this->required ? 1 : 0);

        if ($visible < $least) {
            $problems->add($path, $least === 1 ? 'Add at least one item before publishing.' : "Add at least {$least} items before publishing.");
        }
    }

    private function visible(mixed $value): int
    {
        if (! is_array($value)) {
            return 0;
        }

        return count(array_filter($value, fn (mixed $item) => is_array($item) && ($item['hidden'] ?? false) !== true));
    }

    public function withIds(mixed $value): mixed
    {
        if (! is_array($value) || ! array_is_list($value)) {
            return $value;
        }

        return array_map(function (mixed $item): mixed {
            if (! is_array($item)) {
                return $item;
            }

            $id = Ids::isValid($item['id'] ?? null) ? $item['id'] : Ids::new();
            $rest = Shape::withIds($this->item, $item);
            unset($rest['id']);

            return ['id' => $id, ...$rest];
        }, $value);
    }

    protected function details(): array
    {
        return [
            'one' => $this->one,
            'min' => $this->min ?: null,
            'max' => $this->max,
            'item' => array_map(fn (Field $field) => $field->describe(), $this->item),
        ];
    }
}
