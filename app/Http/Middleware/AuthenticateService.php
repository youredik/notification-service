<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Problem;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Minimal service-to-service auth: a static bearer token. Skipped when no
 * token is configured (local dev). In a real microservice mesh this would
 * be mTLS or signed JWTs — see the README.
 */
final class AuthenticateService
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = config('notifications.auth.token');

        if (is_string($expected) && $expected !== '') {
            $provided = $request->bearerToken();

            if (! is_string($provided) || ! hash_equals($expected, $provided)) {
                return Problem::response(401, 'Unauthorized', 'A valid bearer token is required.');
            }
        }

        return $next($request);
    }
}
