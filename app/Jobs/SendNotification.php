<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\GatewayRateLimiter;
use App\Enums\NotificationStatus;
use App\Gateways\Exceptions\InvalidRecipientException;
use App\Gateways\Exceptions\TransientGatewayException;
use App\Gateways\GatewayManager;
use App\Models\Notification;
use App\Support\NotificationStatusUpdater;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Delivers a single notification through its channel gateway.
 *
 * Reliability properties:
 *   - at-least-once: the broker only drops the message once handle()
 *     returns without throwing (manual ack on success).
 *   - effectively-once: the status guard below + the dedup key handed to
 *     the gateway mean a redelivered message is never sent twice.
 *   - retry: transient gateway errors bubble up so the queue retries with
 *     back-off; permanent errors reject immediately.
 */
final class SendNotification implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries;

    public function __construct(public readonly string $notificationId)
    {
        $this->tries = (int) config('notifications.retry.max_attempts', 3);
    }

    /**
     * Per-attempt back-off in seconds (exponential).
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return config('notifications.retry.backoff', [10, 30, 60]);
    }

    public function handle(
        GatewayManager $gateways,
        NotificationStatusUpdater $statuses,
        GatewayRateLimiter $limiter,
    ): void {
        $notification = Notification::query()->with('batch')->find($this->notificationId);

        if ($notification === null) {
            return; // row no longer exists — nothing to do
        }

        // Idempotency guard: a redelivered message whose row already moved
        // past "queued" must never be processed again.
        if ($notification->status !== NotificationStatus::Queued) {
            return;
        }

        if (! $this->withinRateLimit($notification, $limiter)) {
            // Throttled: re-queue a fresh job with a delay rather than
            // release(), so throttling never burns the retry budget that
            // is reserved for genuine failures.
            self::dispatch($this->notificationId)
                ->onQueue($notification->type->queue())
                ->delay(now()->addSeconds((int) config('notifications.rate_limits.retry_delay', 5)));

            return;
        }

        $notification->increment('attempts');
        $gateway = $gateways->for($notification->channel);

        try {
            $result = $gateway->send(
                $notification->recipient,
                $notification->batch->payload,
                $notification->dedup_key,
            );
        } catch (InvalidRecipientException $e) {
            // Permanent failure — reject immediately, do not retry.
            $statuses->markRejected($notification, $e->getMessage(), ['type' => 'invalid_recipient']);

            return;
        } catch (TransientGatewayException $e) {
            // Temporary failure — let the queue retry with back-off.
            $notification->update(['last_error' => $e->getMessage()]);

            throw $e;
        }

        $applied = $statuses->markSent($notification, $result->provider, $result->providerMessageId);

        if ($applied && (bool) config('notifications.delivery_receipt.simulate')) {
            SimulateDeliveryReceipt::dispatch(
                $notification->getKey(),
                $result->provider,
                $result->providerMessageId,
            )->delay(now()->addSeconds((int) config('notifications.delivery_receipt.delay', 5)));
        }
    }

    /**
     * Called by the queue once the retry budget is exhausted.
     */
    public function failed(Throwable $exception): void
    {
        $notification = Notification::query()->find($this->notificationId);

        if ($notification !== null) {
            app(NotificationStatusUpdater::class)->markRejected(
                $notification,
                'Send failed after retries: '.$exception->getMessage(),
                ['type' => 'retries_exhausted'],
            );
        }
    }

    private function withinRateLimit(Notification $notification, GatewayRateLimiter $limiter): bool
    {
        $limits = config('notifications.rate_limits.'.$notification->channel->value);

        if (! is_array($limits)) {
            return true; // no limit configured for this channel
        }

        return $limiter->attempt(
            'gateway:'.$notification->channel->value,
            (int) $limits['max'],
            (int) $limits['window'],
        );
    }
}
