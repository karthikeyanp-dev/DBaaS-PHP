<?php

namespace App\Cms\Fields;

use App\Cms\Field;
use App\Cms\Problems;

/** A day, stored as 2026-12-20. It is shown as "20 December 2026", in London time. */
class DateField extends Field
{
    public function kind(): string
    {
        return 'date';
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        if (! is_string($value) || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts) !== 1
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            $problems->add($path, 'This must be a date.');
        }
    }
}
