<?php

namespace App\Cms;

use InvalidArgumentException;

/**
 * The definition of one kind of section (BUILD-PLAN.md, architecture 1). One definition drives everything: the check of
 * every save and of Publish, the editor's panels, the gallery, the search text, the import mapping and the
 * "everything is editable" test. Each lives in app/Cms/Sections/<Name>.php and returns Section::define(…).
 *
 * A section is stored flat (docs/decisions.md, "Editing"): its id, its type, whether it is hidden, then its fields and
 * its options. Fields are what is typed into the page; options are the look (style, columns, background).
 */
final class Section
{
    /** @var array<string, Field> */
    private array $fields = [];

    /** @var array<string, Field> */
    private array $options = [];

    private bool $once = false;

    private ?string $help = null;

    /** @var array<string, mixed> */
    private array $sample = [];

    private function __construct(
        public readonly string $type,
        public readonly string $label,
    ) {}

    public static function define(string $type, string $label): self
    {
        if (preg_match('/^[a-z][A-Za-z0-9]*$/', $type) !== 1) {
            throw new InvalidArgumentException("A section type is written like cardsGrid: '{$type}' is not.");
        }

        return new self($type, $label);
    }

    /** @param  array<string, Field>  $fields */
    public function fields(array $fields): self
    {
        $this->fields = $this->named($fields);

        return $this;
    }

    /** @param  array<string, Field>  $options */
    public function options(array $options): self
    {
        $this->options = $this->named($options);

        return $this;
    }

    /** It can stand only once on a page, like a form or the job board. The server checks it. */
    public function once(): self
    {
        $this->once = true;

        return $this;
    }

    public function help(string $text): self
    {
        $this->help = $text;

        return $this;
    }

    /**
     * What the gallery shows and a new section starts with. Without ids: they are given when it is put on a page.
     *
     * @param  array<string, mixed>  $values
     */
    public function sample(array $values): self
    {
        $this->sample = $values;

        return $this;
    }

    public function isOnce(): bool
    {
        return $this->once;
    }

    /** @return array<string, Field> */
    public function fieldsOnly(): array
    {
        return $this->fields;
    }

    /** @return array<string, Field> */
    public function optionsOnly(): array
    {
        return $this->options;
    }

    /** @return array<string, Field> fields and options together, as they are stored */
    public function all(): array
    {
        return [...$this->fields, ...$this->options];
    }

    /** @return array<string, mixed> */
    public function sampleValues(): array
    {
        return $this->sample;
    }

    /**
     * What is wrong with a stored section. Saving checks the shape and the limits; publishing also lists what is
     * missing. A hidden section may stay unfinished: visitors never get it.
     *
     * @param  array<array-key, mixed>  $section
     * @return list<Problem>
     */
    public function check(array $section, Check $check): array
    {
        $problems = new Problems;
        $this->checkInto($section, '', $problems, $check);

        return $problems->all();
    }

    /**
     * The same as check(), with the problems added under a path, as when the section stands in a page.
     *
     * @param  array<array-key, mixed>  $section
     */
    public function checkInto(array $section, string $path, Problems $problems, Check $check): void
    {
        if (! Ids::isValid($section['id'] ?? null)) {
            $problems->add(Path::join($path, 'id'), 'This section has no id.');
        }
        if (($section['type'] ?? null) !== $this->type) {
            $problems->add(Path::join($path, 'type'), "This is not a section of the kind '{$this->type}'.");
        }
        if (isset($section['hidden']) && ! is_bool($section['hidden'])) {
            $problems->add(Path::join($path, 'hidden'), 'This must be yes or no.');
        }

        $hidden = ($section['hidden'] ?? false) === true;
        Shape::object($this->all(), $section, $path, $problems, $hidden ? Check::Save : $check, ['id', 'type', 'hidden']);
    }

    /**
     * A new section, ready to be stored: a new id, every list item with an id, from the given values or else from
     * the sample, and the defaults of the options for whatever is not given.
     *
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>
     */
    public function create(?array $values = null): array
    {
        $values = Shape::withIds($this->all(), [...Shape::defaults($this->all()), ...($values ?? $this->sample)]);
        unset($values['id'], $values['type'], $values['hidden']);

        return ['id' => Ids::new(), 'type' => $this->type, 'hidden' => false, ...$values];
    }

    /**
     * What the editor needs to draw its panels for this kind of section.
     *
     * @return array<string, mixed>
     */
    public function describe(): array
    {
        return array_filter([
            'type' => $this->type,
            'label' => $this->label,
            'help' => $this->help,
            'once' => $this->once ?: null,
            'fields' => array_map(fn (Field $field) => $field->describe(), $this->fields),
            'options' => array_map(fn (Field $field) => $field->describe(), $this->options),
        ], fn (mixed $value) => $value !== null);
    }

    /**
     * @param  array<array-key, Field>  $fields
     * @return array<string, Field>
     */
    private function named(array $fields): array
    {
        foreach (array_keys($fields) as $name) {
            if (! is_string($name) || in_array($name, ['id', 'type', 'hidden'], true) || isset($this->fields[$name]) || isset($this->options[$name])) {
                throw new InvalidArgumentException("The field name '{$name}' cannot be used in the section '{$this->type}'.");
            }
        }

        /** @var array<string, Field> $fields */
        return $fields;
    }
}
