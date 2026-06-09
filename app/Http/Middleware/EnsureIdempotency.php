<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Contracts\IdempotencyStore;
use App\Support\Idempotency\IdempotencyState;
use App\Support\Problem;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Request-level idempotency for the dispatch endpoint.
 *
 * Protects against duplicate dispatch requests from the calling service:
 * the same Idempotency-Key replays the original response instead of
 * starting a second mass send. The claim is atomic, so two concurrent
 * duplicates are handled correctly.
 */
final class EnsureIdempotency
{
    public function __construct(private readonly IdempotencyStore $store) {}

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if (! is_string($key) || trim($key) === '') {
            return Problem::response(400, 'Missing Idempotency-Key', 'The Idempotency-Key header is required.');
        }

        $fingerprint = hash('sha256', $request->getContent());
        $ttl = (int) config('notifications.idempotency.ttl', 86400);

        $outcome = $this->store->begin($key, $fingerprint, $ttl);

        if ($outcome->state === IdempotencyState::Completed) {
            // Replay the original response verbatim.
            return new Response(
                (string) $outcome->body,
                (int) $outcome->statusCode,
                ['Content-Type' => 'application/json', 'Idempotent-Replay' => 'true'],
            );
        }

        if ($outcome->state === IdempotencyState::InProgress) {
            return Problem::response(409, 'Request in progress', 'A request with this Idempotency-Key is still being processed.');
        }

        if ($outcome->state === IdempotencyState::Mismatch) {
            return Problem::response(422, 'Idempotency-Key reused', 'This Idempotency-Key was already used with a different request body.');
        }

        // First time we have seen this key — process and remember the result.
        try {
            $response = $next($request);
        } catch (Throwable $e) {
            // The handler failed (e.g. validation) — release the claim so the
            // caller can retry the same key once the request is fixed.
            $this->store->forget($key);

            throw $e;
        }

        if ($response->isSuccessful()) {
            $this->store->complete($key, $response->getStatusCode(), (string) $response->getContent(), $ttl);
        } else {
            $this->store->forget($key);
        }

        return $response;
    }
}
