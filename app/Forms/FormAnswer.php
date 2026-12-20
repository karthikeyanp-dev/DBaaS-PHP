<?php

namespace App\Forms;

use App\Models\Submission;

/**
 * What taking a form came to (App\Forms\TakeForm): sent, or the problems of its fields, or a reason that belongs to no
 * field (spam, rateLimit, failed), with the words of the message for each in the CMS. With JavaScript the browser gets
 * json(); without it, the page is drawn again with these and the answers put back (state()).
 *
 * @phpstan-type Values array<string, string|list<string>|bool>
 */
final readonly class FormAnswer
{
    /**
     * @param  array<string, string>  $problems  by the name of the field
     * @param  Values  $values  what the visitor sent, tidied, to put back in the form
     */
    public function __construct(
        public int $status,
        public bool $done = false,
        public array $problems = [],
        public ?string $reason = null,
        public array $values = [],
        public ?Submission $submission = null,
    ) {}

    public static function refused(string $reason, int $status): self
    {
        return new self($status, reason: $reason);
    }

    /** @return array{done: true}|array{done: false, reason: string}|array{done: false, problems: array<string, string>} */
    public function json(): array
    {
        return match (true) {
            $this->done => ['done' => true],
            $this->reason !== null => ['done' => false, 'reason' => $this->reason],
            default => ['done' => false, 'problems' => $this->problems],
        };
    }

    /**
     * For the form's template, when the page is drawn again without JavaScript.
     *
     * @return array{done: bool, problems: array<string, string>, reason: string|null, values: Values}
     */
    public function state(): array
    {
        return ['done' => $this->done, 'problems' => $this->problems, 'reason' => $this->reason, 'values' => $this->done ? [] : $this->values];
    }
}
