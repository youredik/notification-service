<?php

declare(strict_types=1);

namespace App\Support\Idempotency;

final readonly class IdempotencyOutcome
{
    public function __construct(
        public IdempotencyState $state,
        public ?int $statusCode = null,
        public ?string $body = null,
    ) {}

    public static function new(): self
    {
        return new self(IdempotencyState::New);
    }

    public static function inProgress(): self
    {
        return new self(IdempotencyState::InProgress);
    }

    public static function completed(int $statusCode, string $body): self
    {
        return new self(IdempotencyState::Completed, $statusCode, $body);
    }

    public static function mismatch(): self
    {
        return new self(IdempotencyState::Mismatch);
    }
}
