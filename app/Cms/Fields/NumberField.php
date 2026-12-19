<?php

namespace App\Cms\Fields;

use App\Cms\Field;
use App\Cms\Problems;

/** A whole number between `min` and `max`. */
class NumberField extends Field
{
    protected int $min = 0;

    protected int $max = 1_000_000;

    public function between(int $min, int $max): static
    {
        $this->min = $min;
        $this->max = $max;

        return $this;
    }

    public function kind(): string
    {
        return 'number';
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        if (! is_int($value)) {
            $problems->add($path, 'This must be a whole number.');
        } elseif ($value < $this->min || $value > $this->max) {
            $problems->add($path, "Use a number from {$this->min} to {$this->max}.");
        }
    }

    protected function details(): array
    {
        return ['min' => $this->min, 'max' => $this->max];
    }
}
