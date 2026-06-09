<?php

declare(strict_types=1);

use App\Http\Middleware\AuthenticateService;
use App\Http\Middleware\EnsureIdempotency;
use App\Http\Middleware\VerifyWebhookSignature;
use App\Support\Problem;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'service.auth' => AuthenticateService::class,
            'idempotency' => EnsureIdempotency::class,
            'webhook.signature' => VerifyWebhookSignature::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Every API error speaks RFC 7807 (application/problem+json).
        $exceptions->render(function (Throwable $e, Request $request): ?JsonResponse {
            if (! $request->is('api/*')) {
                return null; // non-API: keep Laravel's default rendering
            }

            return match (true) {
                $e instanceof ValidationException => Problem::response(
                    422,
                    'Validation failed',
                    'The request payload is invalid.',
                    ['errors' => $e->errors()],
                ),
                $e instanceof ModelNotFoundException,
                $e instanceof NotFoundHttpException => Problem::response(
                    404,
                    'Not found',
                    'The requested resource does not exist.',
                ),
                $e instanceof AuthenticationException => Problem::response(401, 'Unauthorized'),
                $e instanceof HttpExceptionInterface => Problem::response(
                    $e->getStatusCode(),
                    'Request failed',
                    $e->getMessage() !== '' ? $e->getMessage() : null,
                ),
                default => Problem::response(
                    500,
                    'Server error',
                    config('app.debug') === true ? $e->getMessage() : 'An unexpected error occurred.',
                ),
            };
        });
    })->create();
