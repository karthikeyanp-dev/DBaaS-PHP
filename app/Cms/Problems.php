<?php

namespace App\Cms;

/** Collects the problems found while a value is checked against its definition. */
final class Problems
{
    /** @var list<Problem> */
    private array $problems = [];

    public function add(string $path, string $message): void
    {
        $this->problems[] = new Problem($path, $message);
    }

    /** @return list<Problem> */
    public function all(): array
    {
        return $this->problems;
    }

    public function isEmpty(): bool
    {
        return $this->problems === [];
    }

    /** @return array<string, string> path => message, handy in tests */
    public function messages(): array
    {
        $messages = [];
        foreach ($this->problems as $problem) {
            $messages[$problem->path] ??= $problem->message;
        }

        return $messages;
    }
}
