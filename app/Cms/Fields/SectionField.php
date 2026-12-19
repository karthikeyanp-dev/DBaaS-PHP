<?php

namespace App\Cms\Fields;

use App\Cms\Check;
use App\Cms\Field;
use App\Cms\Problems;
use App\Cms\Section;
use App\Cms\Shape;

/**
 * One section of a fixed kind that always stands in its place, like the top of a page (the hero). It is stored as its
 * fields and options only: it has no id, type or "hidden", because it can be neither moved nor taken away.
 */
class SectionField extends Field
{
    public function __construct(public readonly Section $section, string $label = '')
    {
        parent::__construct($label !== '' ? $label : $section->label);
    }

    public function kind(): string
    {
        return 'section';
    }

    public function isEmpty(mixed $value): bool
    {
        return ! is_array($value) || $value === [];
    }

    /** @return array<string, Field> */
    public function fields(): array
    {
        return $this->section->all();
    }

    public function check(mixed $value, string $path, Problems $problems, Check $check): void
    {
        Shape::object($this->section->all(), $value, $path, $problems, $check);
    }

    public function checkMissing(string $path, Problems $problems): void
    {
        $this->check([], $path, $problems, Check::Publish);
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        Shape::object($this->section->all(), $value, $path, $problems, Check::Save);
    }

    public function withIds(mixed $value): mixed
    {
        return is_array($value) ? Shape::withIds($this->section->all(), $value) : $value;
    }

    protected function details(): array
    {
        return ['section' => $this->section->describe()];
    }
}
