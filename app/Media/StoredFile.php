<?php

namespace App\Media;

use App\Models\Media;

/**
 * The result of an upload: the file, and whether the same file was already there.
 */
final readonly class StoredFile
{
    public function __construct(
        public Media $media,
        public bool $alreadyThere,
    ) {}
}
