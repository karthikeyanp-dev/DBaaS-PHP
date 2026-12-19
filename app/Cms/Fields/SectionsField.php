<?php

namespace App\Cms\Fields;

use App\Cms\Check;
use App\Cms\Field;
use App\Cms\Ids;
use App\Cms\Path;
use App\Cms\Problems;
use App\Cms\Section;
use App\Cms\Sections;
use App\Cms\Shape;

/**
 * The sections of a page below its top, in order. Each is stored flat (its id, type, "hidden", then its fields and
 * options) and checked by the definition of its type. A section that may stand only once on a page (`once`) is refused
 * the second time.
 */
class SectionsField extends Field
{
    protected int $max = 60;

    public function kind(): string
    {
        return 'sections';
    }

    public function max(int $sections): static
    {
        $this->max = $sections;

        return $this;
    }

    /** @return array<string, Section> */
    public function types(): array
    {
        return Sections::all();
    }

    public function isEmpty(mixed $value): bool
    {
        return ! is_array($value) || $value === [];
    }

    public function check(mixed $value, string $path, Problems $problems, Check $check): void
    {
        if (! is_array($value) || ! array_is_list($value)) {
            $problems->add($path, 'This must be a list.');

            return;
        }

        if (count($value) > $this->max) {
            $problems->add($path, "Use {$this->max} sections at most.");
        }

        $seen = [];
        $types = [];
        foreach ($value as $position => $section) {
            $id = is_array($section) ? ($section['id'] ?? null) : null;

            if (! is_array($section) || ! Ids::isValid($id)) {
                $problems->add(Path::join($path, (string) $position), 'This section has no id.');

                continue;
            }
            if (isset($seen[$id])) {
                $problems->add(Path::join($path, $id), 'Two sections have the same id.');

                continue;
            }
            $seen[$id] = true;

            $type = $section['type'] ?? null;
            if (! is_string($type) || ! Sections::has($type)) {
                $problems->add(Path::join(Path::join($path, $id), 'type'), 'There is no section of this kind.');

                continue;
            }

            $definition = Sections::get($type);
            if ($definition->isOnce() && isset($types[$type])) {
                $problems->add(Path::join($path, $id), "A page can have one “{$definition->label}” section.");
            }
            $types[$type] = true;

            $definition->checkInto($section, Path::join($path, $id), $problems, $check);
        }
    }

    public function checkMissing(string $path, Problems $problems): void
    {
        // A page may have no sections below its top.
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        $this->check($value, $path, $problems, Check::Save);
    }

    public function withIds(mixed $value): mixed
    {
        if (! is_array($value) || ! array_is_list($value)) {
            return $value;
        }

        return array_map(function (mixed $section): mixed {
            if (! is_array($section) || ! is_string($section['type'] ?? null) || ! Sections::has($section['type'])) {
                return $section;
            }

            $id = Ids::isValid($section['id'] ?? null) ? $section['id'] : Ids::new();
            $rest = Shape::withIds(Sections::get($section['type'])->all(), $section);
            unset($rest['id'], $rest['type'], $rest['hidden']);

            return ['id' => $id, 'type' => $section['type'], 'hidden' => ($section['hidden'] ?? false) === true, ...$rest];
        }, $value);
    }

    protected function details(): array
    {
        return ['max' => $this->max];
    }
}
