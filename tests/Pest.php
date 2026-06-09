<?php

declare(strict_types=1);

use App\Actions\DispatchNotifications;
use App\Actions\DispatchNotificationsInput;
use App\Enums\Channel;
use App\Enums\NotificationType;
use App\Models\Notification;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/*
| Feature/integration tests run the full chain against real infrastructure
| (Postgres, Redis, RabbitMQ).
|
| DatabaseTruncation — not RefreshDatabase — is deliberate: the queue worker
| runs outside the HTTP request's database transaction, so the data has to be
| really committed for the worker to see it, and dispatch()->afterCommit()
| only fires on a real commit. RefreshDatabase wraps each test in a
| transaction and would break both.
*/
pest()->extend(TestCase::class)
    ->use(DatabaseTruncation::class)
    ->beforeEach(function (): void {
        // Disable auth and the simulated DLR for tests — reliably and
        // independent of the container env vars that docker-compose injects.
        config([
            'notifications.auth.token' => null,
            'notifications.delivery_receipt.simulate' => false,
        ]);

        // DatabaseTruncation only resets Postgres, so clear the other stores
        // too: Redis (idempotency keys + rate-limit counters) and the broker
        // queues. Otherwise state leaks between integration tests.
        rescue(fn () => Cache::store('redis')->flush(), report: false);

        foreach (['high', 'default'] as $queue) {
            rescue(function () use ($queue): void {
                $connection = app('queue')->connection('rabbitmq');
                if (method_exists($connection, 'clear')) {
                    $connection->clear($queue);
                }
            }, report: false);
        }
    })
    ->in('Feature');

/**
 * Run the worker in-process until the broker queues drain. This is what lets
 * a test exercise the genuine publish -> consume hop and then assert on the
 * resulting database state and gateway calls.
 */
function drainQueue(string $queues = 'high,default', int $maxTime = 20): void
{
    Artisan::call('queue:work', [
        'connection' => 'rabbitmq',
        '--queue' => $queues,
        '--stop-when-empty' => true,
        '--sleep' => 0,
        '--tries' => (int) config('notifications.retry.max_attempts', 3),
        '--max-time' => $maxTime,
    ]);
}

/**
 * Dispatch a single-recipient notification through the real use case and
 * return its id.
 */
function dispatchOne(Channel $channel, NotificationType $type, string $recipient): string
{
    $payload = $channel === Channel::Sms
        ? ['text' => 'Test message']
        : ['subject' => 'Test', 'body' => 'Test message'];

    app(DispatchNotifications::class)->handle(new DispatchNotificationsInput(
        channel: $channel,
        type: $type,
        payload: $payload,
        recipients: [$recipient],
        idempotencyKey: 'key-'.bin2hex(random_bytes(6)),
    ));

    return (string) Notification::query()->where('recipient', $recipient)->value('id');
}
