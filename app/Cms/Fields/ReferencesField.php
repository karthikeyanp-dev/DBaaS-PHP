<?php

namespace App\Cms\Fields;

use App\Cms\Field;
use App\Cms\Ids;
use App\Cms\Path;
use App\Cms\Problems;

/**
 * Documents or list entries chosen here and put in order here, by their ids: the services a section shows, the
 * certificates of a badge strip. Those that are not live are never drawn.
 */
class ReferencesField extends Field
{
    protected int $max = 100;

    /** @var list<string> */
    protected array $only = [];

    public function __construct(public readonly string $to, string $label = '')
    {
        parent::__construct($label);
    }

    public function max(int $items): static
    {
        $this->max = $items;

        return $this;
    }

    /**
     * Only entries of these kinds can be chosen, such as the client logos. The page leaves out any other.
     *
     * @param  list<string>  $kinds
     */
    public function only(array $kinds): static
    {
        $this->only = $kinds;

        return $this;
    }

    /** @return list<string> */
    public function kinds(): array
    {
        return $this->only;
    }

    public function kind(): string
    {
        return 'references';
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        if (! is_array($value) || ! array_is_list($value)) {
            $problems->add($path, 'This must be a list.');

            return;
        }

        if (count($value) > $this->max) {
            $problems->add($path, "Choose {$this->max} at most.");
        }

        foreach ($value as $position => $id) {
            if (! Ids::isValid($id)) {
                $problems->add(Path::join($path, (string) $position), 'Choose one from the list.');
            }
        }

        if (count(array_unique(array_filter($value, is_string(...)))) !== count($value)) {
            $problems->add($path, 'The same one is chosen twice.');
        }
    }

    protected function details(): array
    {
        return ['to' => $this->to, 'max' => $this->max, 'only' => $this->only ?: null];
    }
}
