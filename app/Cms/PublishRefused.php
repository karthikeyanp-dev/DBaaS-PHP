<?php

namespace App\Cms;

use RuntimeException;

/** Why GoLive::publish() published nothing: drafts changed since the Publish window, or what is missing. */
final class PublishRefused extends RuntimeException
{
    /** @param  array{stale?: list<string>, problems?: array<string, list<array{path: string, message: string}>>}  $answer */
    public function __construct(public readonly array $answer)
    {
        parent::__construct('Nothing was published.');
    }
}
