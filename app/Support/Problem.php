<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * Builds RFC 7807 (application/problem+json) error responses so the API
 * speaks one consistent error format.
 */
final class Problem
{
    /**
     * @param  array<string, mixed>|null  $extra
     */
    public static function response(int $status, string $title, ?string $detail = null, ?array $extra = null): JsonResponse
    {
        $body = array_filter([
            'type' => 'about:blank',
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
        ], static fn (mixed $value): bool => $value !== null);

        if ($extra !== null) {
            $body = array_merge($body, $extra);
        }

        return new JsonResponse($body, $status, ['Content-Type' => 'application/problem+json']);
    }
}
