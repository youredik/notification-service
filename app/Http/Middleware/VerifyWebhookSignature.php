<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Problem;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies an HMAC-SHA256 signature on provider delivery webhooks. Skipped
 * when no secret is configured, so the endpoint stays easy to exercise
 * from Postman during review.
 */
final class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('notifications.webhook.secret');

        if (is_string($secret) && $secret !== '') {
            $signature = $request->header('X-Signature');
            $expected = hash_hmac('sha256', $request->getContent(), $secret);

            if (! is_string($signature) || ! hash_equals($expected, $signature)) {
                return Problem::response(401, 'Invalid webhook signature.');
            }
        }

        return $next($request);
    }
}
