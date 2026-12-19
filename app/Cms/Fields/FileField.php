<?php

namespace App\Cms\Fields;

use App\Cms\Field;
use App\Cms\Ids;
use App\Cms\Problems;

/**
 * A file of Pictures & files, by its id. `accepts` names the kinds it may be (image, svg, pdf, video); the kind is
 * checked against the file when the operation is applied, because that needs the database.
 */
class FileField extends Field
{
    /** @var list<string> */
    protected array $accepts = ['image', 'svg', 'pdf', 'video'];

    public function accepts(string ...$kinds): static
    {
        $this->accepts = array_values($kinds);

        return $this;
    }

    /** @return list<string> */
    public function acceptedKinds(): array
    {
        return $this->accepts;
    }

    public function kind(): string
    {
        return 'file';
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        if (! Ids::isValid($value)) {
            $problems->add($path, 'Choose a file of Pictures & files.');
        }
    }

    protected function details(): array
    {
        return ['accepts' => $this->accepts];
    }
}
