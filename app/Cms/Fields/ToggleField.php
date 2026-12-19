<?php

namespace App\Cms\Fields;

use App\Cms\Field;
use App\Cms\Problems;

/** Yes or no. */
class ToggleField extends Field
{
    public function kind(): string
    {
        return 'toggle';
    }

    public function isEmpty(mixed $value): bool
    {
        return $value !== true;
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        if (! is_bool($value)) {
            $problems->add($path, 'This must be yes or no.');
        }
    }
}
