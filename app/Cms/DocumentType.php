<?php

namespace App\Cms;

use InvalidArgumentException;

/**
 * The definition of one kind of document: page, and later service, policy, menu, site and wording (BUILD-PLAN.md,
 * "Database"). Its fields are what the editor changes by operations and what Publish checks. The address is not one of
 * them: it lives in the document's own columns (draft_slug, live_slug), because it is unique across all documents.
 * Each lives in app/Cms/Documents/<Kind>.php and returns DocumentType::define(…).
 */
final class DocumentType
{
    /** @var array<string, Field> */
    private array $fields = [];

    private function __construct(
        public readonly string $kind,
        public readonly string $label,
        public readonly bool $hasAddress,
    ) {}

    public static function define(string $kind, string $label, bool $hasAddress = true): self
    {
        if (preg_match('/^[a-z]+$/', $kind) !== 1) {
            throw new InvalidArgumentException("A document kind is written like page: '{$kind}' is not.");
        }

        return new self($kind, $label, $hasAddress);
    }

    /** @param  array<string, Field>  $fields */
    public function fields(array $fields): self
    {
        foreach (array_keys($fields) as $name) {
            if (preg_match('/^[a-z][A-Za-z0-9]*$/', $name) !== 1) {
                throw new InvalidArgumentException("The field name '{$name}' cannot be used in the document '{$this->kind}'.");
            }
        }
        $this->fields = $fields;

        return $this;
    }

    /** @return array<string, Field> */
    public function all(): array
    {
        return $this->fields;
    }

    /**
     * What is wrong with the content of a document of this kind.
     *
     * @param  array<array-key, mixed>  $content
     * @return list<Problem>
     */
    public function check(array $content, Check $check): array
    {
        $problems = new Problems;
        Shape::object($this->fields, $content, '', $problems, $check);

        return $problems->all();
    }

    /**
     * New content: an id on every list item and section, and the defaults of the fields that have one.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function create(array $values): array
    {
        /** @var array<string, mixed> */
        return Shape::withIds($this->fields, [...Shape::defaults($this->fields), ...$values]);
    }

    /** @return array<string, mixed> */
    public function describe(): array
    {
        return [
            'kind' => $this->kind,
            'label' => $this->label,
            'fields' => array_map(fn (Field $field) => $field->describe(), $this->fields),
        ];
    }
}
