<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Protects external gateways from being overwhelmed ("контроль лимитов").
 *
 * Backed by Redis so the limit is shared across every worker process.
 */
interface GatewayRateLimiter
{
    /**
     * Try to consume one slot for $key within a fixed window.
     * Returns false when the limit for the current window is exhausted.
     */
    public function attempt(string $key, int $maxPerWindow, int $windowSeconds): bool;

    /**
     * Seconds until the current window resets (for back-off).
     */
    public function availableIn(string $key): int;
}
