<?php

declare(strict_types=1);

return [

    /*
    | Request-level idempotency (the "Idempotency-Key" header).
    */
    'idempotency' => [
        'ttl' => (int) env('IDEMPOTENCY_TTL', 86400), // seconds a key is remembered
    ],

    /*
    | Mass-dispatch fan-out limits.
    */
    'dispatch' => [
        'chunk' => (int) env('DISPATCH_CHUNK', 500),               // rows inserted / jobs published per chunk
        'max_recipients' => (int) env('DISPATCH_MAX_RECIPIENTS', 10000),
    ],

    /*
    | Retry policy for the send job. Back-off is per-attempt (seconds).
    */
    'retry' => [
        'max_attempts' => (int) env('SEND_MAX_ATTEMPTS', 3),
        'backoff' => [10, 30, 60],
    ],

    /*
    | Per-gateway throughput protection ("контроль лимитов"), Redis-backed.
    */
    'rate_limits' => [
        'sms' => [
            'max' => (int) env('RATE_LIMIT_SMS_MAX', 100),
            'window' => (int) env('RATE_LIMIT_SMS_WINDOW', 1),
        ],
        'email' => [
            'max' => (int) env('RATE_LIMIT_EMAIL_MAX', 200),
            'window' => (int) env('RATE_LIMIT_EMAIL_WINDOW', 1),
        ],
        // Delay (seconds) a job is released back to the queue when throttled.
        'retry_delay' => (int) env('RATE_LIMIT_RETRY_DELAY', 5),
    ],

    /*
    | Asynchronous delivery receipt (DLR) simulation. Real providers call
    | our webhook; the mock schedules a delayed job that hits the same
    | code path to move messages sent -> delivered (or rejected).
    */
    'delivery_receipt' => [
        'simulate' => (bool) env('SIMULATE_DELIVERY_RECEIPT', true),
        'delay' => (int) env('DELIVERY_RECEIPT_DELAY', 5),
        'rejection_rate' => (float) env('DELIVERY_REJECTION_RATE', 0.0),
    ],

    /*
    | Gateway behaviour simulation. Defaults are off for a clean demo;
    | raise transient_failure_rate to watch retries/back-off in action.
    */
    'simulation' => [
        'transient_failure_rate' => (float) env('GATEWAY_TRANSIENT_FAILURE_RATE', 0.0),
        'latency_ms' => (int) env('GATEWAY_LATENCY_MS', 0),
    ],

    /*
    | Inbound auth. A static bearer token for the dispatch API and an HMAC
    | secret for provider webhooks (see README for the production story).
    */
    'auth' => [
        'token' => env('SERVICE_AUTH_TOKEN'),
    ],
    'webhook' => [
        'secret' => env('WEBHOOK_SECRET'),
    ],
];
