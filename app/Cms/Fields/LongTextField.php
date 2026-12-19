<?php

namespace App\Cms\Fields;

use App\Cms\Field;
use App\Cms\Problems;
use App\Cms\RichText;

/** Long text as our own small tree, never HTML (App\Cms\RichText). */
class LongTextField extends Field
{
    public function kind(): string
    {
        return 'longText';
    }

    public function isEmpty(mixed $value): bool
    {
        return ! is_array($value) || trim(RichText::plainText($value)) === '';
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        foreach (RichText::problems($value) as $problem) {
            $problems->add($path, $problem);
        }
    }
}
