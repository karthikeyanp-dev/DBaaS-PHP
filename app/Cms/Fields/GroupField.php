<?php

namespace App\Cms\Fields;

use App\Cms\Check;
use App\Cms\Field;
use App\Cms\Problems;
use App\Cms\Shape;

/** Fields that belong together, stored as one object: the section heading, the key figures panel. */
class GroupField extends Field
{
    /** @param  array<string, Field>  $fields */
    public function __construct(public readonly array $fields, string $label = '')
    {
        parent::__construct($label);
    }

    public function kind(): string
    {
        return 'group';
    }

    public function isEmpty(mixed $value): bool
    {
        if (! is_array($value)) {
            return true;
        }

        foreach ($this->fields as $name => $field) {
            if (isset($value[$name]) && ! $field->isEmpty($value[$name])) {
                return false;
            }
        }

        return true;
    }

    public function check(mixed $value, string $path, Problems $problems, Check $check): void
    {
        Shape::object($this->fields, $value, $path, $problems, $check);

        if ($check === Check::Publish && $this->required && $this->isEmpty($value)) {
            $problems->add($path, 'This is needed before publishing.');
        }
    }

    public function checkMissing(string $path, Problems $problems): void
    {
        // A group that was left out is checked as an empty one, so its required fields are named one by one.
        $this->check([], $path, $problems, Check::Publish);
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        Shape::object($this->fields, $value, $path, $problems, Check::Save);
    }

    public function withIds(mixed $value): mixed
    {
        return is_array($value) ? Shape::withIds($this->fields, $value) : $value;
    }

    protected function details(): array
    {
        return ['fields' => array_map(fn (Field $field) => $field->describe(), $this->fields)];
    }
}
