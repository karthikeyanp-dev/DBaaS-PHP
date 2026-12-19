<?php

namespace App\Cms;

use RuntimeException;

/** Why an operation was not applied (app/Cms/Operations.php). Used inside Operations only. */
final class OperationProblem extends RuntimeException
{
    /** @param  array<string, mixed>  $problem */
    private function __construct(private readonly array $problem)
    {
        parent::__construct((string) ($problem['message'] ?? $problem['reason']));
    }

    public static function changed(mixed $current): self
    {
        return new self(['reason' => 'changed', 'current' => $current]);
    }

    public static function gone(): self
    {
        return new self(['reason' => 'gone']);
    }

    public static function refused(string $message): self
    {
        return new self(['reason' => 'refused', 'message' => $message]);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->problem;
    }
}
