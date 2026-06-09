<?php

declare(strict_types=1);

namespace App\Support\Idempotency;

use App\Contracts\IdempotencyStore;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository;

/**
 * Redis-backed idempotency store.
 *
 * {@see begin()} relies on the atomic cache `add()` (Redis SET NX) so two
 * concurrent duplicate requests can never both be treated as the first.
 */
final class RedisIdempotencyStore implements IdempotencyStore
{
    public function __construct(private readonly CacheFactory $cache) {}

    public function begin(string $key, string $fingerprint, int $ttlSeconds): IdempotencyOutcome
    {
        $store = $this->store();
        $cacheKey = $this->cacheKey($key);

        if ($store->add($cacheKey, ['state' => 'in_progress', 'fingerprint' => $fingerprint], $ttlSeconds)) {
            return IdempotencyOutcome::new();
        }

        $record = $store->get($cacheKey);

        if (! is_array($record)) {
            // Entry vanished between add() and get() (TTL/eviction) — treat as new.
            return IdempotencyOutcome::new();
        }

        if (($record['fingerprint'] ?? null) !== $fingerprint) {
            return IdempotencyOutcome::mismatch();
        }

        if (($record['state'] ?? null) === 'completed') {
            return IdempotencyOutcome::completed(
                (int) ($record['status_code'] ?? 200),
                (string) ($record['body'] ?? ''),
            );
        }

        return IdempotencyOutcome::inProgress();
    }

    public function complete(string $key, int $statusCode, string $body, int $ttlSeconds): void
    {
        $store = $this->store();
        $cacheKey = $this->cacheKey($key);

        $record = $store->get($cacheKey);
        $fingerprint = is_array($record) ? ($record['fingerprint'] ?? null) : null;

        $store->put($cacheKey, [
            'state' => 'completed',
            'fingerprint' => $fingerprint,
            'status_code' => $statusCode,
            'body' => $body,
        ], $ttlSeconds);
    }

    public function forget(string $key): void
    {
        $this->store()->forget($this->cacheKey($key));
    }

    private function store(): Repository
    {
        return $this->cache->store('redis');
    }

    private function cacheKey(string $key): string
    {
        return 'idempotency:'.$key;
    }
}
