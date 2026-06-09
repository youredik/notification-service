<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\GatewayRateLimiter;
use App\Contracts\IdempotencyStore;
use App\Gateways\GatewayManager;
use App\Gateways\Mock\MockEmailGateway;
use App\Gateways\Mock\MockSmsGateway;
use App\Support\Idempotency\RedisIdempotencyStore;
use App\Support\RateLimiting\RedisGatewayRateLimiter;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class GatewayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The external gateways are the one true integration seam, so they
        // are swappable. In dev/test these are in-memory mocks.
        $this->app->singleton(GatewayManager::class, static function (): GatewayManager {
            $failureRate = (float) config('notifications.simulation.transient_failure_rate', 0.0);
            $latencyMs = (int) config('notifications.simulation.latency_ms', 0);

            return new GatewayManager([
                new MockSmsGateway($failureRate, $latencyMs),
                new MockEmailGateway($failureRate, $latencyMs),
            ]);
        });

        $this->app->bind(IdempotencyStore::class, RedisIdempotencyStore::class);

        $this->app->bind(GatewayRateLimiter::class, static function (Application $app): RedisGatewayRateLimiter {
            // Back the limiter with Redis so the limit is shared across every
            // worker process, not per-process.
            return new RedisGatewayRateLimiter(
                new RateLimiter($app['cache']->store('redis'))
            );
        });
    }
}
