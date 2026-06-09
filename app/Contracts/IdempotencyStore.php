<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Support\Idempotency\IdempotencyOutcome;

/**
 * Request-level idempotency (the "Idempotency-Key" header).
 *
 * Protects against duplicate dispatch requests from the calling service.
 * Implementations must make {@see begin()} atomic so that two concurrent
 * duplicates cannot both be treated as the first one.
 */
interface IdempotencyStore
{
    /**
     * Atomically claim a key, or report what is already known about it.
     *
     * @param  string  $fingerprint  hash of the request body, used to detect key reuse with a different payload
     */
    public function begin(string $key, string $fingerprint, int $ttlSeconds): IdempotencyOutcome;

    /**
     * Persist the final response so replays can return it verbatim.
     */
    public function complete(string $key, int $statusCode, string $body, int $ttlSeconds): void;

    /**
     * Release a claim (e.g. when the handler failed and the client may retry).
     */
    public function forget(string $key): void;
}
