<?php

namespace App\Cms\Fields;

use App\Cms\Field;
use App\Cms\Icons;
use App\Cms\Problems;

/** One of the icons editors may use (design/icons/ without the five of the interface). */
class IconField extends Field
{
    public function kind(): string
    {
        return 'icon';
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        if ($value !== '' && ! in_array($value, Icons::forEditors(), true)) {
            $problems->add($path, 'Choose one of the icons.');
        }
    }

    protected function details(): array
    {
        return ['icons' => Icons::forEditors()];
    }
}
