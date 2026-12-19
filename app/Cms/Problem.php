<?php

namespace App\Cms;

/**
 * Something wrong with a value, where it is and in words an editor understands. The path names list items by their
 * id, never by position: "cards.01JF….title".
 */
final readonly class Problem
{
    public function __construct(
        public string $path,
        public string $message,
    ) {}
}
