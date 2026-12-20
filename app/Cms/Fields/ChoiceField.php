<?php

namespace App\Cms\Fields;

use App\Cms\Field;
use App\Cms\Problems;

/** One of a fixed set of values. Values are stored as text, also when they look like numbers ("3"). */
class ChoiceField extends Field
{
    /** @var array<string, string> value => label */
    protected array $options = [];

    /** @param  array<int|string, string>  $options */
    public function __construct(array $options, string $label = '')
    {
        parent::__construct($label);

        foreach ($options as $value => $optionLabel) {
            $this->options[(string) $value] = $optionLabel;
        }
    }

    /** @return list<string> */
    public function values(): array
    {
        return array_map(strval(...), array_keys($this->options));
    }

    /**
     * The name of each choice, by its value.
     *
     * @return array<string, string>
     */
    public function names(): array
    {
        return $this->options;
    }

    public function kind(): string
    {
        return 'choice';
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        if (! in_array($value, $this->values(), true)) {
            $problems->add($path, 'Choose one of the options.');
        }
    }

    protected function details(): array
    {
        return ['options' => $this->options];
    }
}
