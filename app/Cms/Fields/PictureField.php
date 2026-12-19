<?php

namespace App\Cms\Fields;

use App\Cms\Check;
use App\Cms\Field;
use App\Cms\Ids;
use App\Cms\Path;
use App\Cms\Problems;
use App\Cms\Shape;

/**
 * A picture of Pictures & files and how it is shown here: { file, alt, focalX, focalY }. The description and the focus
 * point belong to this place on the page, starting from those of the file (docs/decisions.md, "Editing"). A picture
 * without a description is only pointed out at Publish, never refused.
 */
class PictureField extends Field
{
    public function kind(): string
    {
        return 'picture';
    }

    public function isEmpty(mixed $value): bool
    {
        return ! is_array($value) || ! isset($value['file']);
    }

    /** @return array<string, Field> */
    private function parts(): array
    {
        return [
            'file' => (new FileField('Picture'))->accepts('image'),
            'alt' => Field::text('Description')->max(300),
            'focalX' => Field::number('Focus point across')->between(0, 100),
            'focalY' => Field::number('Focus point down')->between(0, 100),
        ];
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        Shape::object($this->parts(), $value, $path, $problems, Check::Save);
    }

    protected function checkComplete(mixed $value, string $path, Problems $problems, Check $check): void
    {
        if ($this->required && $this->isEmpty($value)) {
            $problems->add(Path::join($path, 'file'), 'Choose a picture before publishing.');
        }
    }

    public function checkMissing(string $path, Problems $problems): void
    {
        if ($this->required) {
            $problems->add(Path::join($path, 'file'), 'Choose a picture before publishing.');
        }
    }

    /** True when the value names a file: the id is checked here, the file itself when the page is drawn. */
    public static function names(mixed $value): bool
    {
        return is_array($value) && Ids::isValid($value['file'] ?? null);
    }
}
