<?php

namespace App\Cms;

/** What applying one operation gave: the new content and the operation that takes it back, or a problem. */
final readonly class Applied
{
    /**
     * @param  array<array-key, mixed>  $content
     * @param  array<string, mixed>|null  $inverse  null when there was nothing to do
     * @param  array<string, mixed>|null  $problem  ['reason' => changed|gone|refused, …]
     */
    public function __construct(
        public array $content,
        public ?array $inverse,
        public ?array $problem = null,
    ) {}

    /** @param  array<string, mixed>  $problem */
    public static function problem(array $problem): self
    {
        return new self([], null, $problem);
    }
}
