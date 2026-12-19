<?php

namespace App\Cms\Fields;

use App\Cms\Field;
use App\Cms\Problems;

/** One line of text: no line breaks or control characters, at most `max` characters. */
class TextField extends Field
{
    protected int $max = 200;

    protected ?string $pattern = null;

    protected string $patternMessage = '';

    public function max(int $characters): static
    {
        $this->max = $characters;

        return $this;
    }

    public function pattern(string $regex, string $message): static
    {
        $this->pattern = $regex;
        $this->patternMessage = $message;

        return $this;
    }

    public function kind(): string
    {
        return 'text';
    }

    public function isEmpty(mixed $value): bool
    {
        return ! is_string($value) || trim($value) === '';
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8')) {
            $problems->add($path, 'This must be text.');

            return;
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            $problems->add($path, 'Keep this on one line.');
        } elseif (mb_strlen($value) > $this->max) {
            $problems->add($path, "Use {$this->max} characters at most.");
        } elseif ($this->pattern !== null && $value !== '' && preg_match($this->pattern, $value) !== 1) {
            $problems->add($path, $this->patternMessage);
        }
    }

    protected function details(): array
    {
        return ['max' => $this->max];
    }
}
