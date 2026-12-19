<?php

namespace App\Cms\Fields;

use App\Cms\Field;
use App\Cms\Ids;
use App\Cms\Problems;

/** Another document or list entry by its id. Whether it exists, and is live, is known only when the page is drawn. */
class ReferenceField extends Field
{
    public function __construct(public readonly string $to, string $label = '')
    {
        parent::__construct($label);
    }

    public function kind(): string
    {
        return 'reference';
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        if (! Ids::isValid($value)) {
            $problems->add($path, 'Choose one from the list.');
        }
    }

    protected function details(): array
    {
        return ['to' => $this->to];
    }
}
