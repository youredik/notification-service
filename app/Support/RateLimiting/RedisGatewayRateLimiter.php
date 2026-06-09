<?php

declare(strict_types=1);

namespace App\Support\RateLimiting;

use App\Contracts\GatewayRateLimiter;
use Illuminate\Cache\RateLimiter;

/**
 * Fixed-window limiter on top of Laravel's cache rate limiter. Bound to
 * the Redis store (see GatewayServiceProvider) so the limit is shared
 * across every worker process.
 */
final class RedisGatewayRateLimiter implements GatewayRateLimiter
{
    public function __construct(private readonly RateLimiter $limiter) {}

    public function attempt(string $key, int $maxPerWindow, int $windowSeconds): bool
    {
        if ($this->limiter->tooManyAttempts($key, $maxPerWindow)) {
            return false;
        }

        $this->limiter->hit($key, $windowSeconds);

        return true;
    }

    public function availableIn(string $key): int
    {
        return $this->limiter->availableIn($key);
    }
}
