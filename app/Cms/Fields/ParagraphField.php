<?php

namespace App\Cms\Fields;

use App\Cms\Field;
use App\Cms\Problems;

/** Plain text that may have line breaks, at most `max` characters. A line break counts as one. */
class ParagraphField extends Field
{
    protected int $max = 1000;

    public function max(int $characters): static
    {
        $this->max = $characters;

        return $this;
    }

    public function kind(): string
    {
        return 'paragraph';
    }

    public function isEmpty(mixed $value): bool
    {
        return ! is_string($value) || trim($value) === '';
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8')) {
            $problems->add($path, 'This must be text.');
        } elseif (preg_match('/[\x00-\x09\x0B-\x1F\x7F]/', $value) === 1) {
            $problems->add($path, 'This holds characters that cannot be shown.');
        } elseif (mb_strlen($value) > $this->max) {
            $problems->add($path, "Use {$this->max} characters at most.");
        }
    }

    protected function details(): array
    {
        return ['max' => $this->max];
    }
}
